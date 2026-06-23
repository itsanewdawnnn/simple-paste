# 📄 SimplePaste — Modern Text & File Sharing

**SimplePaste** is a lightweight, self-hosted paste and file sharing platform built entirely with **native PHP, HTML, CSS, and Vanilla JavaScript**.

Designed around simplicity, performance, and ease of deployment, SimplePaste allows users to instantly share text snippets or upload files through a clean **glassmorphism-inspired interface** without requiring databases, frameworks, or external backend services.

The entire application runs from a **single PHP file**, making deployment extremely straightforward while maintaining strong security defaults and a modern user experience.

---

## 🏛 System Architecture

SimplePaste follows a minimalist **single-file architecture** where both backend logic and frontend rendering are managed within a unified PHP application.

### Backend — Native PHP

The backend acts as both the API layer and rendering engine.

**Core Responsibilities**

* Text Paste Storage
* File Upload Handling
* Secure Download Routing
* Administrative Deletion Controls
* Directory Protection
* JSON API Responses
* Automatic Filename Collision Prevention

---

## 📦 Storage Structure

SimplePaste uses a filesystem-based storage model.

```text
/
├── index.php
├── text/
│   ├── example.txt
│   └── .htaccess
└── files/
    ├── document.pdf
    └── .htaccess
```

No database is required.

All content is stored directly on disk using a predictable and transparent directory structure.

---

## 🎨 Design Philosophy

* Clarity First
* Minimal by Default
* Fast Deployment
* Zero Database Dependencies
* Modern Visual Language
* Mobile Friendly
* Maintainable Single-File Architecture

---

## ✨ Interface Highlights

### Glassmorphism Design System

The UI uses:

* Backdrop blur
* Soft transparency
* Subtle shadows
* Rounded layouts
* Clean typography

to create a modern and distraction-free experience.

### Drag & Drop Upload

Files can be uploaded through:

* Traditional file picker
* Drag and drop interface

### SweetAlert2 Notification Layer

All feedback, confirmations, warnings, and administrative prompts use SweetAlert2 instead of native browser dialogs.

### Responsive Layout

The interface adapts automatically across:

* Desktop
* Tablet
* Mobile devices

---

## 🔐 Security Model

SimplePaste includes multiple layers of built-in protection.

### File Execution Protection

Uploaded files are protected using automatically generated `.htaccess` rules.

```apache
php_flag engine off
```

This prevents uploaded PHP files from executing even if they reach the server.

---

### Dangerous Extension Blocking

Blocked extensions include:

```text
php
php3
php4
php5
phtml
phar
htaccess
```

Uploads matching these extensions are rejected automatically.

---

### Administrative Access Control

Deletion operations require an administrator password.

Supported operations:

* Delete individual items
* Delete all stored content

The password is verified server-side before any destructive action is performed.

---

## 🧩 Functional Overview

| Component     | Responsibility                       |
| ------------- | ------------------------------------ |
| Backend       | Upload processing & API routing      |
| Frontend      | User interface & interaction         |
| Storage       | Local filesystem                     |
| Notifications | SweetAlert2                          |
| Security      | Extension filtering & access control |
| Downloads     | Secure file delivery                 |
| Sharing       | Public URL generation                |

---

## ⚙️ API Endpoints

### Text Operations

| Endpoint             | Description             |
| -------------------- | ----------------------- |
| `?action=upload`     | Create a new text paste |
| `?view=filename.txt` | View stored paste       |

---

### File Operations

| Endpoint                 | Description     |
| ------------------------ | --------------- |
| `?action=upload_file`    | Upload a file   |
| `?action=get&f=file.ext` | Download a file |

---

### Management Operations

| Endpoint         | Description                        |
| ---------------- | ---------------------------------- |
| `?action=list`   | Retrieve all stored items          |
| `?action=delete` | Delete item(s) with admin password |

---

## 🚀 Deployment

### Requirements

* PHP 7.4+
* Apache (recommended)
* mod_rewrite enabled
* File write permissions

---

### Installation

1. Upload the PHP file to your server

2. Ensure PHP has permission to create directories

```bash
chmod 755 .
```

3. Open the application in your browser

4. The following directories will be created automatically:

```text
/text
/files
```

5. Start sharing text and files immediately

---

## 📁 Upload Limits

Default configuration:

| Setting           | Value            |
| ----------------- | ---------------- |
| Maximum File Size | 100 MB           |
| Text Storage      | Unlimited        |
| Storage Engine    | Local Filesystem |

The upload limit can be modified through:

```php
$MAX_BYTES = 100 * 1024 * 1024;
```

---

## ⚡ Technical Characteristics

* Single PHP File Architecture
* No Database Required
* No Framework Dependencies
* No Composer Packages
* No Build Process
* Filesystem-Based Storage
* Automatic Collision Handling
* Responsive Interface
* Modern Glassmorphism UI

---

## 📄 License

This project is released as open-source software.

Built with precision.  
Designed with restraint.
