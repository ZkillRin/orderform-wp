# Bakpak Forms

A WordPress plugin for creating, managing and sharing dynamic forms.

## Project status

Under development.

## Planned features

- Create, edit, duplicate and manage forms.
- Publish forms with shareable public links.
- Collect and store form submissions in WordPress.
- Support multiple question types.
- Allow file uploads with a 10 MB limit per question.
- Store participant uploads in Google Drive.
- Manage forms and submissions from the WordPress dashboard.

## Initial architecture

```text
bakpak-forms/
├── bakpak-forms.php
├── includes/
│   ├── class-bpf-database.php
│   ├── class-bpf-activator.php
│   ├── class-bpf-deactivator.php
│   └── class-bpf-admin.php
├── admin/
├── public/
└── assets/
```

## Installation

1. Copy the `bakpak-forms` directory into `wp-content/plugins/`.
2. Open the WordPress administration dashboard.
3. Navigate to Plugins.
4. Activate Bakpak Forms.

## Development

This project is being developed incrementally. Features will be documented as they are implemented.
