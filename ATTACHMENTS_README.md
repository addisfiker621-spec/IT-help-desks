# Attachment System Implementation

## Overview

The IT Help Desk ticket attachment system allows employees to upload files when creating tickets, and provides secure download/deletion capabilities with role-based permissions.

---

## Components Created

### 1. **AttachmentHandler.php** (`includes/AttachmentHandler.php`)

Main upload processing class that handles:

- **File Validation:**
  - Upload errors (UPLOAD_ERR_OK check)
  - File size limit (10 MB max)
  - File extension whitelist
  - MIME type verification

- **Security:**
  - Unique filename generation (prevents overwriting)
  - Original filename stored in DB for display
  - No direct file access via predictable URLs

- **File Processing:**
  - Moves file from temp to uploads/tickets/
  - Saves metadata to database

### 2. **download_attachment.php**

Secure download endpoint with:

- **Authentication:** Requires logged-in user
- **Permission Checks:**
  - **Admin:** Can download any attachment
  - **Employee:** Only from own tickets
  - **Technician:** Only from assigned tickets
- **Security Headers:** Prevents caching, forces download

### 3. **delete_attachment.php**

Deletion endpoint with permission rules:

- **Admin:** Can always delete
- **Employee:** Only if ticket status is 'open' (before assignment)
- **Technician:** Cannot delete
- **File Cleanup:** Removes file from disk and database record

### 4. **attachment_helpers.php**

Display functions for ticket pages:

- `getFileIcon()` - Returns emoji icon based on file type
- `displayTicketAttachments()` - Generates HTML with download/delete buttons
- `formatBytes()` - Converts bytes to readable format (KB, MB, GB)
- `getStorageUsed()` - Gets total storage statistics

### 5. **database/schema_attachments.sql**

Database schema:

```sql
CREATE TABLE ticket_attachments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    ticket_id INT NOT NULL,
    original_filename VARCHAR(255),
    stored_filename VARCHAR(255) UNIQUE,
    file_size INT,
    mime_type VARCHAR(100),
    uploaded_at TIMESTAMP,
    FOREIGN KEY (ticket_id) REFERENCES tickets(id)
);
```

---

## Upload Workflow

```
Employee selects files
        ↓
Validate errors, size, extension, MIME type
        ↓
Generate unique filename (e.g., a7f2b8c9.pdf)
        ↓
Move file to uploads/tickets/
        ↓
Insert record in ticket_attachments table
        ↓
Display success message
```

## Download Workflow

```
User requests download_attachment.php?id=25
        ↓
Check if user is logged in
        ↓
Fetch attachment from database
        ↓
Verify permission (employee/technician/admin)
        ↓
Read file and send with Content-Disposition header
        ↓
File downloads to user's computer
```

## Delete Workflow

```
User clicks Delete button
        ↓
Fetch attachment details
        ↓
Check deletion permission
        ↓
Delete file from disk
        ↓
Delete database record
        ↓
Log activity
        ↓
Show success message
```

---

## File Types Allowed

- **Documents:** pdf, doc, docx, xls, xlsx, txt, csv
- **Images:** jpg, jpeg, png, gif, bmp
- **Archives:** zip, rar

Each file must also pass MIME type verification to prevent spoofing.

---

## Features

### 🔐 Security

- Unique filenames prevent directory traversal
- Permission verification on every download/delete
- MIME type validation prevents malicious uploads
- File size limits prevent storage abuse
- Activity logging for all operations

### 👤 Role-Based Permissions

| Action | Employee | Technician | Admin |
|--------|----------|-----------|-------|
| Upload | Own tickets only | No | No |
| Download | Own tickets | Assigned tickets | All |
| Delete | If ticket open | No | Yes |

### 📊 Storage Tracking

`getStorageUsed()` provides:
- Total storage used (bytes and formatted)
- Number of files
- Average file size

### 🎯 Future Enhancements

1. **Cloud Storage:** Replace `uploads/tickets/` with AWS S3, Azure Blob, etc.
2. **Virus Scanning:** Integrate ClamAV or Windows Defender
3. **Image Preview:** Thumbnail generation for images
4. **Comment Attachments:** Technicians can attach files to comments
5. **Archive Management:** Auto-delete old attachments

---

## Integration Steps

### 1. Create Database Table

```bash
mysql < database/schema_attachments.sql
```

### 2. Include in Ticket Creation

Already added to `employee/create_ticket.php`

### 3. Display on Ticket View Pages

Add to `employee/ticket_view.php`, `technician/ticket_view.php`:

```php
require_once "../includes/attachment_helpers.php";

echo displayTicketAttachments(
    $pdo,
    $ticketId,
    $_SESSION['user_role'],
    getUserId(),
    $ticket['status'] // ticket status for permission check
);
```

---

## Configuration

| Setting | Value | Location |
|---------|-------|----------|
| Max file size | 10 MB | `AttachmentHandler.php:$maxFileSize` |
| Upload directory | `uploads/tickets/` | `create_ticket.php` |
| Allowed extensions | 14 types | `AttachmentHandler.php:$allowedExtensions` |

---

## Notes

- Files are stored with randomized names (security)
- Original filename kept in database for display
- MIME type stored for proper Content-Type headers
- Activity logged for compliance/audit
- File deletions remove from both disk and database
