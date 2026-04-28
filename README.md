# Moodle Custom Plugins

This repository contains custom Moodle plugins for [lms.minhtrungai.com](https://lms.minhtrungai.com).

## Plugin Structure

```
local/
  ├── learningpath/     # Learning path management system
  ├── catalogue/        # Course catalogue management
  ├── playlist/         # Course playlist functionality
  ├── api/             # Custom API endpoints
  ├── cohortauto/       # Automatic cohort enrollment
  ├── course_templates/ # Course templates
  └── exalib/          # Extended library functions

blocks/
  ├── catalogue/        # Catalogue block
  └── learningpath/    # Learning path block
```

## Installation

Copy plugins to your Moodle installation:

```bash
# Copy local plugins
cp -r local/* /var/www/moodle/local/

# Copy block plugins  
cp -r blocks/* /var/www/moodle/blocks/

# Run Moodle upgrade
cd /var/www/moodle
php admin/cli/upgrade.php
```

## Requirements

- Moodle 5.0.2+
- PHP 8.3+

## License

GPL v3 (same as Moodle)
