# Moodle Custom Plugins

This repository contains custom Moodle plugins for lms.minhtrungai.com

## Plugins

### Local Plugins
- `local/learningpath` - Learning path management
- `local/catalogue` - Course catalogue

### Block Plugins
- `blocks/catalogue` - Catalogue block
- `blocks/learningpath` - Learning path block

## Installation

Copy the plugin folders to your Moodle installation:
```bash
cp -r local/* /var/www/moodle/local/
cp -r blocks/* /var/www/moodle/blocks/
```

