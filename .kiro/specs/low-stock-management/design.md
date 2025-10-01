# Design Document

## Overview

The Low Stock Management system will be implemented as a comprehensive inventory monitoring solution within the existing POS application. The design leverages the current Laravel backend architecture and Vue 3 frontend to provide real-time low stock tracking, notifications, and management tools. The system will integrate seamlessly with existing product management, sales processing, and inventory adjustment workflows.

## Architecture

### Backend Architecture

The low stock functionality will be built using Laravel's existing architecture patterns:

- **Models**: Extend existing Product model with low stock methods and scopes
- **Controllers**: Create LowStockController for API endpoints
- **Services**: Implement LowStockService for business logic
- **Events**: Create inventory events for real-time notifications
- **Jobs**: Background jobs for notification processing
- **Policies**: Extend existing authorization for low stock access

### Frontend Architecture

The frontend will follow the existing Vue 3 + TypeScript + Inertia.js pattern:

- **Pages**: New LowStock.vue page component
- **Components**: Reusable low stock indicator components
- **Stores**: Pinia store for low stock state management
- **Composables**: Vue composables for low stock logic
- **Types**: TypeScript interfaces for low stock data

### Database Design

Leverage existing database schema with minimal additions:

- **Products table**: Already has `stock_quantity` and `low_stock_threshold` columns
- **Inventory_adjustments table**: Existing table for tracking stock changes
- **New notifications table**: For storing low stock alerts

## Components and Interfaces

### Backend Components

#### LowStockController
```php
class LowStockController extends Controller
{
    public function index(): JsonResponse
    public function getReorderReport(): JsonResponse
    public function quickRestock(Product $product, Request $request): JsonResponse
    public function updateThreshold(Product $product, Request $request): JsonResponse
}
```

#### LowStockService
```php
class LowStockService
{
    public function getLowStockProducts(): Collection
    public function generateReorderReport(): array
    public function checkLowStockStatus(Product $product): bool
    public function createLowStockNotification(Product $product): void
    public function clearLowStockNotification(Product $product): void
}
```

#### Product Model Extensions
```php
// Add to existing Product model
public function scopeLowStock($query)
public function isLowStock(): bool
public function getStockPercentage(): float
public function getSuggestedReorderQuantity(): int
```

### Frontend Components

#### LowStock.vue (Main Page)
- Display low stock products in a data table
- Filter and search functionality
- Quick restock modals
- Export reorder reports
- Real-time updates via WebSocket

#### LowStockIndicator.vue (Reusable Component)
- Visual indicator for low stock status
- Used in product lists, POS interface, and search results
- Color-coded status (green, yellow, red)

#### QuickRestockModal.vue
- Modal for quick inventory adjustments
- Form validation and submission
- Integration with existing inventory adjustment system

#### ReorderReportModal.vue
- Generate and display reorder reports
- Group by distributor
- Export functionality (PDF/CSV)

### API Endpoints

```
GET /api/low-stock - Get all low stock products
GET /api/low-stock/report - Generate reorder report
POST /api/low-stock/{product}/restock - Quick restock product
PUT /api/products/{product}/threshold - Update low stock threshold
GET /api/notifications/low-stock - Get low stock notifications
DELETE /api/notifications/low-stock/{notification} - Clear notification
```

## Data Models

### Low Stock Product Response
```typescript
interface LowStockProduct {
  id: number
  name: string
  sku: string
  barcode?: string
  current_quantity: number
  low_stock_threshold: number
  stock_percentage: float
  distributor: {
    id: number
    name: string
    contact_info?: string
  }
  suggested_reorder_quantity: number
  last_sale_date?: string
}
```

### Reorder Report
```typescript
interface ReorderReport {
  distributor: {
    id: number
    name: string
    contact_info?: string
  }
  products: LowStockProduct[]
  total_products: number
  estimated_cost: number
}
```

### Low Stock Notification
```typescript
interface LowStockNotification {
  id: number
  product_id: number
  product_name: string
  current_quantity: number
  threshold: number
  created_at: string
  is_read: boolean
}
```

## Error Handling

### Backend Error Handling
- Validate low stock threshold values (must be positive integers)
- Handle database connection issues gracefully
- Provide meaningful error messages for API responses
- Log low stock events for audit purposes

### Frontend Error Handling
- Display user-friendly error messages for failed operations
- Handle network connectivity issues
- Provide fallback UI states for loading and error conditions
- Validate form inputs before submission

### Edge Cases
- Handle products with zero or negative stock
- Manage concurrent restock operations
- Handle missing distributor information
- Deal with products without set thresholds

## Testing Strategy

### Backend Testing
- Unit tests for LowStockService methods
- Feature tests for API endpoints
- Database tests for model scopes and relationships
- Integration tests for notification system

### Frontend Testing
- Component tests for Vue components
- Integration tests for user workflows
- E2E tests for critical paths (viewing low stock, restocking)
- Accessibility tests for screen readers

### Test Scenarios
1. **Low Stock Detection**: Verify products are correctly identified as low stock
2. **Threshold Updates**: Test threshold modification and immediate recalculation
3. **Quick Restock**: Test inventory adjustment through quick restock feature
4. **Notifications**: Verify notification creation and clearing
5. **Reorder Reports**: Test report generation and export functionality
6. **Real-time Updates**: Test WebSocket updates for inventory changes

### Performance Testing
- Load testing for low stock queries with large product catalogs
- Stress testing notification system with high-frequency stock changes
- Memory usage testing for real-time updates
- Database query optimization verification

## Integration Points

### Existing System Integration
- **Sales System**: Integrate low stock indicators in POS interface
- **Product Management**: Add threshold settings to product forms
- **Inventory System**: Trigger low stock checks on inventory changes
- **Notification System**: Extend existing notification framework
- **Reporting System**: Add low stock reports to existing report menu

### Real-time Updates
- Use Laravel Echo and Pusher for real-time inventory updates
- Broadcast events when stock levels change
- Update low stock status immediately across all connected clients
- Maintain WebSocket connections for live notifications

### Permission Integration
- Extend existing Spatie permission system
- Create permissions: `view-low-stock`, `manage-low-stock`, `restock-products`
- Role-based access: Cashiers can view, Managers can restock, Admins can configure
- Integrate with existing middleware and policies