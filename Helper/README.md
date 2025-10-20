# RoleHelper - Usage Guide

## Overview
`RoleHelper` is a helper class created to check and manage customer roles in the Futter Dashboard system.

## Available Roles
- `super_admin`: Super Admin - has full permissions, no approval needed
- `admin`: Admin - has management rights but needs approval
- `logistic`: Logistic - only has permission to edit EAN
- `supplier`: Supplier - has permission to manage orders

## Usage

### 1. Inject RoleHelper into your class

```php
use Ecentura\FutterDashboard\Helper\RoleHelper;

class YourClass
{
    private $roleHelper;

    public function __construct(RoleHelper $roleHelper)
    {
        $this->roleHelper = $roleHelper;
    }
}
```

### 2. Role checking methods

#### Get current role
```php
$currentRole = $this->roleHelper->getCurrentCustomerRole();
```

#### Check specific role
```php
// Check if Super Admin
if ($this->roleHelper->isSuperAdmin()) {
    // Logic for Super Admin
}

// Check if Admin
if ($this->roleHelper->isAdmin()) {
    // Logic for Admin
}

// Check if Logistic
if ($this->roleHelper->isLogistic()) {
    // Logic for Logistic
}

// Check if Supplier
if ($this->roleHelper->isSupplier()) {
    // Logic for Supplier
}
```

#### Check permissions
```php
// Check if can approve (Super Admin only)
if ($this->roleHelper->canApprove()) {
    // Can approve requests
}

// Check if can manage products without approval
if ($this->roleHelper->canManageProductsWithoutApproval()) {
    // Can manage products directly
}

// Check if can edit EAN (Logistic only)
if ($this->roleHelper->canEditEan()) {
    // Can edit EAN
}

// Check if can manage orders (Supplier only)
if ($this->roleHelper->canManageOrders()) {
    // Can manage orders
}

// Check if needs approval for product changes
if ($this->roleHelper->needsApprovalForProductChanges()) {
    // Need to send request for approval
}
```

### 3. Check role by Customer ID

```php
$customerId = 123;
$customerRole = $this->roleHelper->getCustomerRoleById($customerId);

// Or check directly
if ($this->roleHelper->customerHasRole($customerId, 'super_admin')) {
    // This customer is Super Admin
}
```

### 4. Utility methods

```php
// Get all available roles
$allRoles = $this->roleHelper->getAllRoles();

// Check if role is valid
if ($this->roleHelper->isValidRole('super_admin')) {
    // Role is valid
}
```

## Example usage in Controller

```php
<?php
namespace Ecentura\FutterDashboard\Controller\Product;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Ecentura\FutterDashboard\Helper\RoleHelper;

class Create extends Action
{
    private $roleHelper;

    public function __construct(Context $context, RoleHelper $roleHelper)
    {
        parent::__construct($context);
        $this->roleHelper = $roleHelper;
    }

    public function execute()
    {
        // Check permissions before allowing product creation
        if (!$this->roleHelper->canManageProductsWithoutApproval() &&
            !$this->roleHelper->isAdmin()) {
            $this->messageManager->addErrorMessage('You do not have permission to create products');
            return $this->_redirect('*/*/');
        }

        // Product creation logic...
    }
}
```

## Example usage in Template (.phtml)

```php
<?php
/** @var \Ecentura\FutterDashboard\Helper\RoleHelper $roleHelper */
$roleHelper = $this->helper(\Ecentura\FutterDashboard\Helper\RoleHelper::class);
?>

<?php if ($roleHelper->isSuperAdmin()): ?>
    <button class="btn btn-primary">Approve All</button>
<?php endif; ?>

<?php if ($roleHelper->canEditEan()): ?>
    <input type="text" name="ean" placeholder="EAN Code">
<?php endif; ?>

<?php if ($roleHelper->needsApprovalForProductChanges()): ?>
    <div class="alert alert-info">
        Your changes need to be approved by Super Admin
    </div>
<?php endif; ?>
```

## Important Notes

1. This helper only works when customer is logged in
2. If customer is not logged in, methods will return `null` or `false`
3. Always check permissions before performing important actions
4. Use permission checking methods instead of direct role checking when possible
