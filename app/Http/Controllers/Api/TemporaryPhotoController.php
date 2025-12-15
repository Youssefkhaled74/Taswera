<?php

namespace App\Http\Controllers\Api;

use Carbon\Carbon;
use App\Models\User;
use App\Models\Staff;
use App\Traits\ApiResponse;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Models\TemporaryPhoto;
use App\Models\TemporaryPhotoCompressed;
use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;

/**
 * TemporaryPhotoController
 * 
 * Handles the approval workflow for photos:
 * 1. Upload photos to temporary storage (pending approval)
 * 2. Approve photos to move them to main photos table
 */
class TemporaryPhotoController extends Controller
{
    use ApiResponse;

    /**
     * Upload a single photo to temporary storage (requires approval before moving to main photos table).
     * 
     * This endpoint is part of the approval workflow:
     * 1. Upload photo -> temporary_photos table (status: pending)
     * 2. Approve photos -> moves to photos table (status: approved)
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function uploadPhoto(Request $request): JsonResponse
    {
        // Validate input
        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|exists:staff,id',
            'barcode_prefix' => 'required|string|min:4|max:6',
            'photo' => 'required|image', // Max 10MB
            'photo_compressed' => 'nullable|image', // optional compressed photo
        ]);

        if ($validator->fails()) {
            return $this->errorResponse($validator->errors(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $validated = $validator->validated();
        
        // Explicitly cast to ensure we have strings/integers, not arrays
        $barcodePrefix = is_array($validated['barcode_prefix']) 
            ? $validated['barcode_prefix'][0] 
            : $validated['barcode_prefix'];
        $employeeId = is_array($validated['employee_id']) 
            ? (int)$validated['employee_id'][0] 
            : (int)$validated['employee_id'];

        // Validate barcode prefix exists in users table
        $user = User::where('barcode', $barcodePrefix)->first();
        if (!$user) {
            return $this->errorResponse('Barcode prefix not found', Response::HTTP_NOT_FOUND);
        }

        // Validate employee exists and is not soft-deleted
        $employee = Staff::where('id', $employeeId)
            ->whereNull('deleted_at')
            ->first();

        if (!$employee) {
            return $this->errorResponse('Employee not found or has been deleted', Response::HTTP_NOT_FOUND);
        }

        // Get branch from employee
        $branchId = (int)$employee->branch_id;
        if ($branchId == null) {
            return $this->errorResponse('Branch not found for this employee', Response::HTTP_NOT_FOUND);
        }

        // Prepare date-based directory structure
        $today = Carbon::now();
        $year = $today->year;
        $month = str_pad($today->month, 2, '0', STR_PAD_LEFT);
        $day = str_pad($today->day, 2, '0', STR_PAD_LEFT);

        // Generate unique filename
        $photoFile = $request->file('photo');
        $uniqueCode = Str::random(6);
        $filename = $barcodePrefix . '_' . $uniqueCode . '.' . $photoFile->getClientOriginalExtension();
        
        // Create directory structure: /photos/{year}/{month}/{day}/{barcodePrefix}/
        $directory = public_path("photos/$year/$month/$day/$barcodePrefix");
        if (!File::exists($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        // Move file to destination
        $photoFile->move($directory, $filename);

        // Relative path for database storage
        $relativePath = "/photos/$year/$month/$day/$barcodePrefix/$filename";

        // Save to temporary_photos table with status 'pending'
        $temporaryPhoto = TemporaryPhoto::create([
            'user_id' => null, // Will be assigned later
            'barcode_prefix' => (string)$barcodePrefix,
            'file_path' => (string)$relativePath,
            'original_filename' => (string)$filename,
            'uploaded_by' => (int)$employeeId,
            'branch_id' => (int)$branchId,
            'status' => 'pending', // Waiting for approval
            'sync_status' => 'pending',
            'is_edited' => false,
        ]);

        // Process optional compressed photo and save record in compressed temporary table
        $temporaryPhotoCompressedArray = null;
        if ($request->hasFile('photo_compressed')) {
            $compressedFile = $request->file('photo_compressed');
            $compressedUnique = Str::random(6);
            $compressedFilename = $barcodePrefix . '_compressed_' . $compressedUnique . '.' . $compressedFile->getClientOriginalExtension();

            // Move compressed file to same directory
            $compressedFile->move($directory, $compressedFilename);

            $compressedRelativePath = "/photos/$year/$month/$day/$barcodePrefix/$compressedFilename";

            $temporaryPhotoCompressed = TemporaryPhotoCompressed::create([
                'user_id' => null,
                'barcode_prefix' => (string)$barcodePrefix,
                'file_path' => (string)$compressedRelativePath,
                'original_filename' => (string)$compressedFilename,
                'temporary_photo_id' => $temporaryPhoto->id,
                'uploaded_by' => (int)$employeeId,
                'branch_id' => (int)$branchId,
                'status' => 'pending',
                'sync_status' => 'pending',
                'is_edited' => false,
            ]);

            $temporaryPhotoCompressedArray = $temporaryPhotoCompressed->toArray();
            $temporaryPhotoCompressedArray['file_path'] = config('app.url') . $temporaryPhotoCompressed->file_path;
        }

        // Add full URL to file_path for response (main photo)
        $temporaryPhotoArray = $temporaryPhoto->toArray();
        $temporaryPhotoArray['file_path'] = config('app.url') . $temporaryPhoto->file_path;

        return $this->successResponse([
            'temporary_photo' => $temporaryPhotoArray,
            'temporary_photo_compressed' => $temporaryPhotoCompressedArray,
            'message' => 'Photo uploaded to temporary storage. Waiting for approval.',
        ], 'Photo uploaded successfully', 201);
    }

    /**
     * Approve all pending photos in temporary storage and move them to the main photos table.
     * 
     * This endpoint completes the approval workflow by:
     * 1. Fetching all photos with status 'pending' from temporary_photos
     * 2. Moving each photo to the main photos table with status 'approved'
     * 3. Deleting the approved photos from temporary_photos
     * 
     * Optional filters: barcode_prefix, employee_id, branch_id
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function approvePhotos(Request $request): JsonResponse
    {
        // Validate optional filters
        $validated = Validator::make($request->all(), [
            'barcode_prefix' => 'nullable|string|min:4|max:6',
            'employee_id' => 'nullable|exists:staff,id',
            'branch_id' => 'nullable|integer|exists:branches,id',
            'photo_ids' => 'nullable|array',
            'photo_ids.*' => 'integer|exists:temporary_photos,id',
        ]);

        if ($validated->fails()) {
            return $this->errorResponse($validated->errors(), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        // Build query for pending temporary photos
        $query = TemporaryPhoto::where('status', 'pending');

        // Apply optional filters
        if ($request->filled('barcode_prefix')) {
            $query->where('barcode_prefix', $request->input('barcode_prefix'));
        }

        if ($request->filled('employee_id')) {
            $query->where('uploaded_by', $request->input('employee_id'));
        }

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->input('branch_id'));
        }

        if ($request->filled('photo_ids')) {
            $query->whereIn('id', $request->input('photo_ids'));
        }

        // Get all pending photos matching the filters
        $temporaryPhotos = $query->get();

        if ($temporaryPhotos->isEmpty()) {
            return $this->errorResponse('No pending photos found to approve', Response::HTTP_NOT_FOUND);
        }

        $approvedPhotos = [];
        $failedPhotos = [];

        // Move each temporary photo to the main photos table
        foreach ($temporaryPhotos as $tempPhoto) {
            try {
                // Use the approve() method from TemporaryPhoto model
                $photo = $tempPhoto->approve();
                $approvedPhotos[] = $photo;
            } catch (\Exception $e) {
                $failedPhotos[] = [
                    'id' => $tempPhoto->id,
                    'error' => $e->getMessage(),
                ];
            }
        }

        return $this->successResponse([
            'approved_count' => count($approvedPhotos),
            'failed_count' => count($failedPhotos),
            'approved_photos' => $approvedPhotos,
            'failed_photos' => $failedPhotos,
        ], 'Photos approved and moved to main storage successfully', 200);
    }

    /**
     * Get all pending temporary photos (optional filters).
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function getPendingPhotos(Request $request): JsonResponse
    {
        $query = TemporaryPhoto::where('status', 'pending');

        // Apply optional filters
        if ($request->filled('barcode_prefix')) {
            $query->where('barcode_prefix', $request->input('barcode_prefix'));
        }

        if ($request->filled('employee_id')) {
            $query->where('uploaded_by', $request->input('employee_id'));
        }

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->input('branch_id'));
        }

        $photos = $query->with(['uploader', 'branch'])->get();

        return $this->successResponse([
            'count' => $photos->count(),
            'photos' => $photos,
        ], 'Pending photos retrieved successfully');
    }

    /**
     * Delete/reject a temporary photo.
     * 
     * @param int $id
     * @return JsonResponse
     */
    public function deletePhoto(int $id): JsonResponse
    {
        $photo = TemporaryPhoto::find($id);

        if (!$photo) {
            return $this->errorResponse('Temporary photo not found', Response::HTTP_NOT_FOUND);
        }

        // Delete physical file if exists
        $filePath = public_path($photo->file_path);
        if (File::exists($filePath)) {
            File::delete($filePath);
        }

        // Delete database record
        $photo->delete();

        return $this->successResponse(null, 'Temporary photo deleted successfully');
    }
}
