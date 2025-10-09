# Formatter Module

This custom Drupal module provides specialized field formatters for enhanced content display.

## Features

### Taxonomy URL Formatter
- **ID**: `taxonomy_url_text`
- **Field Types**: Entity Reference (targeting taxonomy terms)
- **Description**: Displays taxonomy term URLs as text with various formatting options

**Settings:**
- **URL Format**: Choose between absolute URL, relative URL, or path only
- **Show Base URL Only**: Option to display only the base domain
- **Custom Prefix**: Add custom text before the URL

### Document Link Formatter  
- **ID**: `document_link_formatter`
- **Field Types**: Entity Reference (targeting media entities)
- **Description**: Creates formatted links for media file downloads with Bootstrap icons

**Settings:**
- **Link Text**: Customizable with tokens `[filename]` and `[fileicon]`
- **CSS Class**: Add custom CSS classes
- **Link Target**: Choose window/tab behavior
- **Show Full Path**: Option to display full file URL as text

**Features:**
- Automatic file type detection and Bootstrap icons
- Contextual Bootstrap color classes
- Support for various file types (PDF, DOC, XLS, PPT, images, archives, media)

## Installation

1. Place this module in `/web/modules/custom/formatter/`
2. Enable the module via Drush: `drush en formatter`
3. Or enable via the Drupal admin interface at `/admin/modules`

## Usage

After enabling the module, the formatters will be available in the "Manage Display" settings for entity view modes where compatible field types are present.

## Dependencies

- Drupal Core: Field, Taxonomy, File, Media modules
- Compatible with Drupal 9, 10, and 11