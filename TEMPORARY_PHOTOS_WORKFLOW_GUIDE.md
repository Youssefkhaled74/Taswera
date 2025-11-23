# 📸 Photo Upload Solutions - Complete Guide

## 🎯 Overview

This guide covers **TWO SOLUTIONS** for photo uploads:

### Solution 1: Chunked Upload (For Large Batches)
- Upload photos in **small chunks** (30-50 photos per request)
- Solves HTTP 413 "Content Too Large" error
- Direct upload to main `photos` table
- **Use when**: Uploading 100+ photos at once

### Solution 2: Temporary Photos with Approval Workflow
- Upload photos to **temporary storage** first
- Review and approve before going live
- Quality control and validation
- **Use when**: Need manual approval before photos go public

---

## 📦 Solution 1: Chunked Upload (Large Batches)

### When to Use?
- Uploading **100-200+ photos** at once
- Getting HTTP 413 errors with regular upload
- Need to bypass server upload limits
- Want faster, parallel uploads

### Endpoints

#### Option A: Chunked Upload (Recommended for 100+ photos)
```
POST /api/branch-manager/photos/upload-chunked
```

**Features:**
- Max **50 photos** per request
- Tracks chunk progress (chunk 1 of 5, etc.)
- Direct to main `photos` table
- No approval needed

**Request (Form Data):**
```
employee_ids[]: 1               (array of employee IDs)
employee_ids[]: 2
barcode_prefix: ABC123          (4-6 characters)
photos[]: [file1.jpg]           (max 50 files, 10MB each)
photos[]: [file2.jpg]
chunk_number: 1                 (optional: current chunk number)
total_chunks: 5                 (optional: total chunks)
```

**Example: Upload 200 photos in 5 chunks**

Chunk 1 (photos 1-40):
```bash
POST /api/branch-manager/photos/upload-chunked

Body (form-data):
- employee_ids[]: 1
- employee_ids[]: 2
- barcode_prefix: ABC123
- chunk_number: 1
- total_chunks: 5
- photos[]: [select 40 photos]
```

Chunk 2 (photos 41-80):
```bash
POST /api/branch-manager/photos/upload-chunked

Body (form-data):
- employee_ids[]: 1
- employee_ids[]: 2
- barcode_prefix: ABC123
- chunk_number: 2
- total_chunks: 5
- photos[]: [select next 40 photos]
```

... repeat for chunks 3, 4, 5

**Response:**
```json
{
  "success": true,
  "message": "Photos uploaded successfully",
  "data": {
    "photos": [...],
    "count": 40,
    "chunk_number": 1,
    "total_chunks": 5
  }
}
```

#### Option B: Legacy Upload (Max 50 photos)
```
POST /api/branch-manager/photos/upload
```

**Note:** This is the old endpoint, now limited to 50 photos max to prevent errors.

**Request (Form Data):**
```
employee_ids[]: 1
employee_ids[]: 2
barcode_prefix: ABC123
photos[]: [max 50 files]
```

### JavaScript Example (Frontend Implementation)

```javascript
async function uploadPhotosInChunks(photos, employeeIds, barcodePrefix) {
    const CHUNK_SIZE = 30; // 30 photos per request
    const chunks = [];
    
    // Split photos into chunks
    for (let i = 0; i < photos.length; i += CHUNK_SIZE) {
        chunks.push(photos.slice(i, i + CHUNK_SIZE));
    }
    
    const totalChunks = chunks.length;
    const results = [];
    
    // Upload each chunk
    for (let i = 0; i < chunks.length; i++) {
        const formData = new FormData();
        formData.append('barcode_prefix', barcodePrefix);
        formData.append('chunk_number', i + 1);
        formData.append('total_chunks', totalChunks);
        
        // Add employee IDs
        employeeIds.forEach(id => formData.append('employee_ids[]', id));
        
        // Add photos for this chunk
        chunks[i].forEach(photo => formData.append('photos[]', photo));
        
        try {
            const response = await fetch('/api/branch-manager/photos/upload-chunked', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            results.push(result);
            
            console.log(`✅ Uploaded chunk ${i + 1}/${totalChunks}`);
            console.log(`   Photos in this chunk: ${result.data.count}`);
            
            // Optional: Show progress to user
            updateProgressBar((i + 1) / totalChunks * 100);
            
        } catch (error) {
            console.error(`❌ Error uploading chunk ${i + 1}:`, error);
        }
    }
    
    return results;
}

// Usage:
const photos = document.getElementById('fileInput').files;
const employeeIds = [1, 2, 3];
const barcodePrefix = 'ABC123';

uploadPhotosInChunks(Array.from(photos), employeeIds, barcodePrefix)
    .then(results => {
        console.log('✅ All chunks uploaded!');
        console.log(`Total photos uploaded: ${results.reduce((sum, r) => sum + r.data.count, 0)}`);
    });
```

### Validation Rules (Chunked Upload)
- `employee_ids[]`: Required, array, min 1, must exist in staff table
- `barcode_prefix`: Required, string, 4-6 characters, must exist in users table
- `photos[]`: Required, array, min 1, **max 50 files**
- Each photo: Max **10MB**, must be image
- `chunk_number`: Optional, integer, min 1
- `total_chunks`: Optional, integer, min 1

### Benefits
✅ No HTTP 413 errors  
✅ Upload 200+ photos easily  
✅ Track progress with chunks  
✅ Photos go directly to main table  
✅ Fast and efficient  

### When NOT to Use?
❌ Need approval before photos go live  
❌ Want to review photos first  
❌ Quality control required  

---

## 📦 Solution 2: Temporary Photos with Approval Workflow

### When to Use?
- Need **manual approval** before photos go public
- Want to **review quality** before approval
- Need **quality control** process
- Want ability to **reject** bad photos easily

### Workflow Overview

1. **Upload photos** to temporary storage (status: pending)
2. **Review** pending photos
3. **Approve** good photos → moved to main `photos` table
4. **Reject/Delete** bad photos → permanently removed

### Database Setup (Temporary Photos Only)

#### Step 1: Run Migration

```bash
# Run this command in your terminal to create the temporary_photos table
php artisan migrate
```

#### Step 2: SQL Schema (Already Created by Migration)

```sql
CREATE TABLE `temporary_photos` (
  `id` BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NULL,
  `barcode_prefix` VARCHAR(32) NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `original_filename` VARCHAR(255) NULL,
  `thumbnail_path` VARCHAR(255) NULL,
  `uploaded_by` BIGINT UNSIGNED NULL,
  `branch_id` BIGINT UNSIGNED NOT NULL,
  `is_edited` TINYINT(1) DEFAULT 0,
  `status` VARCHAR(255) DEFAULT 'pending',
  `sync_status` VARCHAR(255) DEFAULT 'pending',
  `metadata` JSON NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  
  KEY `temporary_photos_barcode_prefix_index` (`barcode_prefix`),
  KEY `temporary_photos_status_index` (`status`),
  KEY `temporary_photos_uploaded_by_index` (`uploaded_by`),
  KEY `temporary_photos_branch_id_index` (`branch_id`),
  
  CONSTRAINT `temporary_photos_user_id_foreign` 
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `temporary_photos_uploaded_by_foreign` 
    FOREIGN KEY (`uploaded_by`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
  CONSTRAINT `temporary_photos_branch_id_foreign` 
    FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE CASCADE
);
```

---

## 🚀 API Endpoints

### 1. Upload Single Photo to Temporary Storage

**Endpoint:**
```
POST /api/temp/upload-photo
```

**Purpose:**  
Upload one photo at a time to temporary storage. The photo will have `status = 'pending'` and wait for approval.

**Request (Form Data):**
```
employee_id: 1                  (required, integer, must exist in staff table)
barcode_prefix: ABC123          (required, string, 4-6 characters, must exist in users table)
photo: [file.jpg]               (required, image file, max 10MB)
```

**Example using Postman:**
1. Set method to `POST`
2. URL: `http://your-domain.com/api/temp/upload-photo`
3. Body → form-data:
   - Key: `employee_id` → Value: `1`
   - Key: `barcode_prefix` → Value: `ABC123`
   - Key: `photo` → Type: File → Select image file

**Response (Success - 201):**
```json
{
  "success": true,
  "message": "Photo uploaded successfully",
  "data": {
    "temporary_photo": {
      "id": 1,
      "user_id": null,
      "barcode_prefix": "ABC123",
      "file_path": "/photos/2025/11/18/ABC123/ABC123_a3f5g2.jpg",
      "original_filename": "ABC123_a3f5g2.jpg",
      "uploaded_by": 1,
      "branch_id": 5,
      "status": "pending",
      "sync_status": "pending",
      "is_edited": false,
      "created_at": "2025-11-18T10:30:00.000000Z",
      "updated_at": "2025-11-18T10:30:00.000000Z"
    },
    "message": "Photo uploaded to temporary storage. Waiting for approval."
  }
}
```

**Response (Error - 404):**
```json
{
  "success": false,
  "message": "Barcode prefix not found"
}
```

---

### 2. Get All Pending Photos

**Endpoint:**
```
GET /api/temp/pending-photos
```

**Purpose:**  
Retrieve all photos waiting for approval. Optionally filter by barcode, employee, or branch.

**Query Parameters (Optional):**
```
barcode_prefix: ABC123          (filter by specific barcode)
employee_id: 1                  (filter by specific employee)
branch_id: 5                    (filter by specific branch)
```

**Example Requests:**

Get all pending photos:
```
GET /api/temp/pending-photos
```

Get pending photos for specific barcode:
```
GET /api/temp/pending-photos?barcode_prefix=ABC123
```

Get pending photos uploaded by specific employee:
```
GET /api/temp/pending-photos?employee_id=1
```

**Response (Success - 200):**
```json
{
  "success": true,
  "message": "Pending photos retrieved successfully",
  "data": {
    "count": 3,
    "photos": [
      {
        "id": 1,
        "barcode_prefix": "ABC123",
        "file_path": "/photos/2025/11/18/ABC123/ABC123_a3f5g2.jpg",
        "original_filename": "ABC123_a3f5g2.jpg",
        "uploaded_by": 1,
        "branch_id": 5,
        "status": "pending",
        "created_at": "2025-11-18T10:30:00.000000Z",
        "uploader": {
          "id": 1,
          "name": "Ahmed Mohamed",
          "role": "photographer"
        },
        "branch": {
          "id": 5,
          "name": "Cairo Branch"
        }
      },
      {
        "id": 2,
        "barcode_prefix": "ABC123",
        "file_path": "/photos/2025/11/18/ABC123/ABC123_b7h4k9.jpg",
        "status": "pending",
        ...
      }
    ]
  }
}
```

---

### 3. Approve Photos (Move to Main Photos Table)

**Endpoint:**
```
POST /api/temp/approve-photos
```

**Purpose:**  
Approve pending photos and move them from `temporary_photos` table to the main `photos` table. Once approved, photos will have `status = 'approved'` and be deleted from temporary storage.

**Request (JSON - All Fields Optional):**

**Option A: Approve ALL pending photos**
```json
{}
```

**Option B: Approve specific photos by IDs**
```json
{
  "photo_ids": [1, 2, 3]
}
```

**Option C: Approve by barcode**
```json
{
  "barcode_prefix": "ABC123"
}
```

**Option D: Approve by employee**
```json
{
  "employee_id": 1
}
```

**Option E: Approve by branch**
```json
{
  "branch_id": 5
}
```

**Option F: Combine filters**
```json
{
  "barcode_prefix": "ABC123",
  "employee_id": 1,
  "photo_ids": [1, 2]
}
```

**Example using Postman:**
1. Set method to `POST`
2. URL: `http://your-domain.com/api/temp/approve-photos`
3. Body → raw → JSON:
```json
{
  "photo_ids": [1, 2, 3]
}
```

**Response (Success - 200):**
```json
{
  "success": true,
  "message": "Photos approved and moved to main storage successfully",
  "data": {
    "approved_count": 3,
    "failed_count": 0,
    "approved_photos": [
      {
        "id": 15,
        "user_id": null,
        "barcode_prefix": "ABC123",
        "file_path": "/photos/2025/11/18/ABC123/ABC123_a3f5g2.jpg",
        "uploaded_by": 1,
        "branch_id": 5,
        "status": "approved",
        "created_at": "2025-11-18T10:35:00.000000Z"
      },
      {
        "id": 16,
        "status": "approved",
        ...
      }
    ],
    "failed_photos": []
  }
}
```

**Response (Error - 404):**
```json
{
  "success": false,
  "message": "No pending photos found to approve"
}
```

---

### 4. Delete/Reject Temporary Photo

**Endpoint:**
```
DELETE /api/temp/photos/{id}
```

**Purpose:**  
Permanently delete a photo from temporary storage. The physical file will also be deleted.

**Example:**
```
DELETE /api/temp/photos/5
```

**Response (Success - 200):**
```json
{
  "success": true,
  "message": "Temporary photo deleted successfully",
  "data": null
}
```

**Response (Error - 404):**
```json
{
  "success": false,
  "message": "Temporary photo not found"
}
```

---

## 📖 Complete Workflow Examples

### Example 1: Chunked Upload (200 Photos)

**Scenario:** Upload 200 photos for customer "ABC123" using chunked upload

**Step 1: Split photos into chunks**
```
Total photos: 200
Chunk size: 40 photos
Total chunks needed: 5
```

**Step 2: Upload each chunk**

```bash
# Chunk 1 (Photos 1-40)
POST /api/branch-manager/photos/upload-chunked
Form Data:
- employee_ids[]: 1
- employee_ids[]: 2
- barcode_prefix: ABC123
- chunk_number: 1
- total_chunks: 5
- photos[]: [40 files]

# Chunk 2 (Photos 41-80)
POST /api/branch-manager/photos/upload-chunked
Form Data:
- employee_ids[]: 1
- employee_ids[]: 2
- barcode_prefix: ABC123
- chunk_number: 2
- total_chunks: 5
- photos[]: [40 files]

# ... repeat for chunks 3, 4, 5
```

**Step 3: Verify all photos uploaded**
```
Total uploaded: 200 photos
All in main `photos` table
Status: pending
Ready to use immediately
```

---

### Example 2: Temporary Photos with Approval (5 Photos)

**Scenario:** Upload and approve 5 photos for customer "ABC123" with quality control

**Step 1: Upload photos one by one**

```bash
# Photo 1
POST /api/temp/upload-photo
{
  employee_id: 1,
  barcode_prefix: "ABC123",
  photo: file1.jpg
}

# Photo 2
POST /api/temp/upload-photo
{
  employee_id: 1,
  barcode_prefix: "ABC123",
  photo: file2.jpg
}

# ... repeat for photos 3, 4, 5
```

**Step 2: Review pending photos**

```bash
GET /api/temp/pending-photos?barcode_prefix=ABC123

# You'll see all 5 photos with status "pending"
```

**Step 3: Approve good photos, delete bad ones**

```bash
# Delete photo ID 3 (bad quality)
DELETE /api/temp/photos/3

# Approve the rest (IDs 1, 2, 4, 5)
POST /api/temp/approve-photos
{
  "photo_ids": [1, 2, 4, 5]
}

# Or approve all pending for this barcode:
POST /api/temp/approve-photos
{
  "barcode_prefix": "ABC123"
}
```

**Step 4: Verify photos are in main table**

Now the 4 approved photos are in the `photos` table with `status = 'approved'` and deleted from `temporary_photos`.

---

## 🔧 Testing with cURL

### Chunked Upload Testing:
```bash
# Upload chunk 1
curl -X POST http://localhost/api/branch-manager/photos/upload-chunked \
  -F "employee_ids[]=1" \
  -F "employee_ids[]=2" \
  -F "barcode_prefix=ABC123" \
  -F "chunk_number=1" \
  -F "total_chunks=3" \
  -F "photos[]=@photo1.jpg" \
  -F "photos[]=@photo2.jpg" \
  -F "photos[]=@photo3.jpg"
```

### Temporary Photos Testing:

#### Upload Photo:
```bash
curl -X POST http://localhost/api/temp/upload-photo \
  -F "employee_id=1" \
  -F "barcode_prefix=ABC123" \
  -F "photo=@/path/to/photo.jpg"
```

#### Get Pending Photos:
```bash
curl -X GET "http://localhost/api/temp/pending-photos?barcode_prefix=ABC123"
```

### Approve Photos:
```bash
curl -X POST http://localhost/api/temp/approve-photos \
  -H "Content-Type: application/json" \
  -d '{"photo_ids": [1, 2, 3]}'
```

### Delete Photo:
```bash
curl -X DELETE http://localhost/api/temp/photos/5
```

---

## ✅ Validation Rules

### Upload Photo:
- `employee_id`: Required, must exist in `staff` table, not soft-deleted
- `barcode_prefix`: Required, 4-6 characters, must exist in `users` table
- `photo`: Required, must be image, max 10MB

### Approve Photos (All Optional):
- `barcode_prefix`: String, 4-6 characters
- `employee_id`: Integer, must exist in `staff` table
- `branch_id`: Integer, must exist in `branches` table
- `photo_ids`: Array of integers, each ID must exist in `temporary_photos` table

---

## 📁 File Storage Structure

Photos are stored in:
```
public/photos/{year}/{month}/{day}/{barcodePrefix}/{filename}

Example:
public/photos/2025/11/18/ABC123/ABC123_a3f5g2.jpg
```

Database stores relative path:
```
/photos/2025/11/18/ABC123/ABC123_a3f5g2.jpg
```

---

## 🔒 Security Notes

1. **Employee validation**: Only valid, non-deleted staff can upload
2. **Barcode validation**: Barcode must exist before upload
3. **File validation**: Only images, max 10MB
4. **Branch validation**: Employee must belong to a branch
5. **Unique filenames**: Random 6-character code prevents duplicates

---

## 🆚 Comparison: Which Solution to Use?

| Feature | **Chunked Upload** | **Temporary Photos** |
|---------|-------------------|---------------------|
| **Endpoint** | `/photos/upload-chunked` | `/temp/upload-photo` |
| **Use Case** | Large batches (100+ photos) | Quality control |
| **Upload Size** | Up to 50 photos per chunk | 1 photo at a time |
| **Approval** | ❌ Auto-approved | ✅ Manual approval required |
| **Speed** | ⚡ Fast (batch upload) | 🐢 Slower (single uploads) |
| **Review Process** | ❌ No review | ✅ Can review before approval |
| **Error Prevention** | ✅ Solves HTTP 413 | ✅ Quality control |
| **Storage** | Direct to `photos` table | Temporary → then `photos` |
| **Delete Option** | ❌ Hard to undo | ✅ Easy to reject |
| **Best For** | Mass photo uploads | Important/reviewed photos |

### Decision Guide:

**Use Chunked Upload when:**
- ✅ Uploading **100-200+ photos** at once
- ✅ Getting HTTP 413 errors
- ✅ Photos don't need manual review
- ✅ Want photos available immediately
- ✅ Speed is priority

**Use Temporary Photos when:**
- ✅ Need **quality control**
- ✅ Want to review before publishing
- ✅ Need approval workflow
- ✅ Uploading critical/important photos
- ✅ Want ability to easily reject bad photos

**Can combine both:**
- Upload 200 photos using chunked upload to temp storage (if such feature is added)
- Review and approve in batches

---

## 🔒 Security Notes

1. **Employee validation**: Only valid, non-deleted staff can upload
2. **Barcode validation**: Barcode must exist before upload
3. **File validation**: Only images, max 10MB per file
4. **Branch validation**: Employee must belong to a branch
5. **Unique filenames**: Random 6-character code prevents duplicates
6. **Chunk size limit**: Max 50 photos per chunk to prevent server overload

---

## 💡 Best Practices

### For Chunked Upload:
1. **Split large batches**: Divide 200+ photos into chunks of 30-40 photos
2. **Track progress**: Use `chunk_number` and `total_chunks` to show user progress
3. **Handle errors**: Retry failed chunks automatically
4. **Show feedback**: Display upload progress bar to users
5. **Test limits**: Test with your server's max upload size first

### For Temporary Photos:
1. **Use for quality control**: Upload photos to temp first, review, then approve
2. **Filter before approve**: Use filters to approve specific batches
3. **Delete bad photos**: Remove low-quality photos before approval
4. **Monitor pending count**: Regularly check and approve pending photos
5. **Set time limits**: Auto-delete pending photos older than 7 days

---

## 🐛 Common Errors

### Chunked Upload Errors:

#### "Request Entity Too Large (413)"
- **Cause**: Uploading too many photos in one chunk
- **Solution**: Reduce chunk size to 30-40 photos

#### "Maximum execution time exceeded"
- **Cause**: Chunk processing takes too long
- **Solution**: Reduce chunk size or increase PHP `max_execution_time`

#### "Photos array exceeds maximum of 50"
- **Cause**: Trying to upload more than 50 photos per chunk
- **Solution**: Split into smaller chunks

### Temporary Photos Errors:

#### "Barcode prefix not found"
- **Cause**: Barcode doesn't exist in `users` table
- **Solution**: Create user with this barcode first

### "Employee not found or has been deleted"
- **Cause**: Invalid employee ID or soft-deleted
- **Solution**: Use valid, active employee ID

### "No pending photos found to approve"
- **Cause**: No photos match the filter criteria
- **Solution**: Check filters or upload photos first

### "Temporary photo not found"
- **Cause**: Photo ID doesn't exist
- **Solution**: Use correct photo ID from pending photos list

---

## 📊 Database Queries (For Manual Inspection)

### Chunked Upload Queries:

```sql
-- See all photos uploaded today
SELECT * FROM photos 
WHERE DATE(created_at) = CURDATE()
ORDER BY created_at DESC;

-- Count photos by barcode prefix
SELECT barcode_prefix, COUNT(*) as count 
FROM photos 
GROUP BY barcode_prefix 
ORDER BY count DESC;

-- See photos uploaded by specific employee
SELECT p.*, s.name as employee_name 
FROM photos p 
JOIN staff s ON p.uploaded_by = s.id 
WHERE p.uploaded_by = 1;

-- Check upload progress (photos per hour today)
SELECT HOUR(created_at) as hour, COUNT(*) as count 
FROM photos 
WHERE DATE(created_at) = CURDATE() 
GROUP BY HOUR(created_at) 
ORDER BY hour;
```

### Temporary Photos Queries:

```sql
-- See all pending temporary photos
SELECT * FROM temporary_photos WHERE status = 'pending';

-- Count pending photos by barcode
SELECT barcode_prefix, COUNT(*) as count 
FROM temporary_photos 
WHERE status = 'pending' 
GROUP BY barcode_prefix;

-- See photos uploaded by specific employee
SELECT * FROM temporary_photos WHERE uploaded_by = 1;

-- See photos for specific branch
SELECT tp.*, b.name as branch_name 
FROM temporary_photos tp 
JOIN branches b ON tp.branch_id = b.id 
WHERE tp.status = 'pending';

-- Clean up old pending photos (older than 7 days)
DELETE FROM temporary_photos 
WHERE status = 'pending' 
AND created_at < DATE_SUB(NOW(), INTERVAL 7 DAY);
```

---

## 🎉 Quick Start Checklists

### For Chunked Upload (Large Batches):

**Setup:**
- [ ] Verify server PHP settings (upload_max_filesize, post_max_size)
- [ ] Test with small batch first (10 photos)
- [ ] Configure chunk size (recommended: 30-40 photos)

**Testing:**
- [ ] Test chunked upload: `POST /api/branch-manager/photos/upload-chunked`
- [ ] Upload 3 chunks with different `chunk_number` values
- [ ] Verify all photos in main `photos` table
- [ ] Check file paths are correct in public/photos directory
- [ ] Verify photos assigned to correct employees

**Production:**
- [ ] Implement progress bar in frontend
- [ ] Add error handling for failed chunks
- [ ] Test with maximum expected photo count (e.g., 200 photos)
- [ ] Monitor server performance during upload

---

### For Temporary Photos (Approval Workflow):

**Setup:**
- [ ] Run `php artisan migrate` to create temporary_photos table
- [ ] Verify foreign keys are working correctly
- [ ] Test database connections

**Testing:**
- [ ] Test upload: `POST /api/temp/upload-photo`
- [ ] Check pending: `GET /api/temp/pending-photos`
- [ ] Test approve: `POST /api/temp/approve-photos`
- [ ] Test delete: `DELETE /api/temp/photos/{id}`
- [ ] Verify photos moved to main `photos` table
- [ ] Verify temporary photos deleted after approval

**Production:**
- [ ] Set up automated cleanup for old pending photos (7+ days)
- [ ] Add notification system for pending approvals
- [ ] Create admin dashboard to view pending photos
- [ ] Implement bulk approval UI

---

## 🚀 API Endpoints Summary

### Chunked Upload Endpoints:
```
POST   /api/branch-manager/photos/upload-chunked    (Upload 1-50 photos per chunk)
POST   /api/branch-manager/photos/upload            (Legacy: max 50 photos)
```

### Temporary Photos Endpoints:
```
POST   /api/temp/upload-photo          (Upload single photo to temp)
GET    /api/temp/pending-photos        (Get all pending photos)
POST   /api/temp/approve-photos        (Approve and move to main table)
DELETE /api/temp/photos/{id}           (Delete temporary photo)
```

---

**Need help? Contact your development team! 🚀**
