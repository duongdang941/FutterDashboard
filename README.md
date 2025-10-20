# Futter Dashboard Module

## Introduction

The Futter Dashboard module provides product, order, and supplier management functions with a user-friendly and efficient interface.

## Main Features

### Product Management
- Create new products with multi-step process
- Quick edit product information
- Upload and manage product images
- Strong data validation

### Order Management
- Update order status
- Track order history
- Support synchronization with external systems

### Supplier Management
- Add, edit, delete suppliers
- Manage orders by supplier

## Installation

1. Copy the module directory to `app/code/Ecentura/FutterDashboard`
2. Run the following commands:
```bash
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento cache:clean
```

## Configuration

### JavaScript Configuration

#### `create.js`
- Manage product creation form
- Data validation
- Support modal mode

#### `edit.js`
- Manage quick edit mode
- Input validation
- Flexible change saving

#### `image-upload.js`
- Upload and manage images
- Safe file checking
- Support drag and drop

## Security

- Input data validation
- Access permission checking
- File upload restrictions
- Sensitive information encryption

## Performance

- Query result caching
- Database index addition
- Query optimization

## Webhook and Synchronization

- Notifications on product changes
- Support synchronization with external systems

## Logging

- Detailed logging for each event
- No sensitive information logging
- Debug support

## Requirements

- Magento 2.4.x
- PHP 7.4+
- ES6 supported browser

## Support

Contact: support@ecentura.com
