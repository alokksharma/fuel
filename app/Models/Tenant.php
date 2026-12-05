<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'tenants';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'domain',
        'phone',
        'email',
        'drug_license_no',
        'document_path',
        'plan',
        'trial_ends_at',
        'status',
    ];

    /**
     * Users belonging to this tenant.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'tenant_id');
    }

    /**
     * Products belonging to this tenant.
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'tenant_id');
    }

    /**
     * Medicines belonging to this tenant.
     */
    public function medicines(): HasMany
    {
        return $this->hasMany(Medicine::class, 'tenant_id');
    }

    /**
     * Categories belonging to this tenant.
     */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class, 'tenant_id');
    }

    /**
     * Brands belonging to this tenant.
     */
    public function brands(): HasMany
    {
        return $this->hasMany(Brand::class, 'tenant_id');
    }

    /**
     * Manufacturers belonging to this tenant.
     */
    public function manufacturers(): HasMany
    {
        return $this->hasMany(Manufacturer::class, 'tenant_id');
    }

    /**
     * Stock locations belonging to this tenant.
     */
    public function stockLocations(): HasMany
    {
        return $this->hasMany(StockLocation::class, 'tenant_id');
    }

    /**
     * Medicine batches belonging to this tenant.
     */
    public function medicineBatches(): HasMany
    {
        return $this->hasMany(MedicineBatch::class, 'tenant_id');
    }

    /**
     * Inventory stocks belonging to this tenant.
     */
    public function inventoryStocks(): HasMany
    {
        return $this->hasMany(InventoryStock::class, 'tenant_id');
    }

    /**
     * Stock transfers belonging to this tenant.
     */
    public function stockTransfers(): HasMany
    {
        return $this->hasMany(StockTransfer::class, 'tenant_id');
    }

    /**
     * Stock adjustments belonging to this tenant.
     */
    public function stockAdjustments(): HasMany
    {
        return $this->hasMany(StockAdjustment::class, 'tenant_id');
    }

    /**
     * Suppliers registered under this tenant.
     */
    public function suppliers(): HasMany
    {
        return $this->hasMany(Supplier::class, 'tenant_id');
    }

    /**
     * Purchase orders created under this tenant.
     */
    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'tenant_id');
    }

    /**
     * Goods receipts (GRN) under this tenant.
     */
    public function goodsReceipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class, 'tenant_id');
    }

    /**
     * Supplier invoices under this tenant.
     */
    public function supplierInvoices(): HasMany
    {
        return $this->hasMany(SupplierInvoice::class, 'tenant_id');
    }

    /**
     * Supplier payments made under this tenant.
     */
    public function supplierPayments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class, 'tenant_id');
    }

    /**
     * Purchase returns recorded under this tenant.
     */
    public function purchaseReturns(): HasMany
    {
        return $this->hasMany(PurchaseReturn::class, 'tenant_id');
    }

    /**
     * Customers belonging to this tenant.
     */
    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class, 'tenant_id');
    }

    /**
     * Doctors associated with this tenant.
     */
    public function doctors(): HasMany
    {
        return $this->hasMany(Doctor::class, 'tenant_id');
    }

    /**
     * Sales orders created under this tenant.
     */
    public function salesOrders(): HasMany
    {
        return $this->hasMany(SalesOrder::class, 'tenant_id');
    }

    /**
     * Sales invoices issued under this tenant.
     */
    public function salesInvoices(): HasMany
    {
        return $this->hasMany(SalesInvoice::class, 'tenant_id');
    }

    /**
     * Customer payments received under this tenant.
     */
    public function customerPayments(): HasMany
    {
        return $this->hasMany(CustomerPayment::class, 'tenant_id');
    }

    /**
     * Sales returns recorded under this tenant.
     */
    public function salesReturns(): HasMany
    {
        return $this->hasMany(SalesReturn::class, 'tenant_id');
    }

    /**
     * Unified payments under this tenant.
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'tenant_id');
    }

    /**
     * Operating expenses under this tenant.
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class, 'tenant_id');
    }

    /**
     * Expense categories configured for this tenant.
     */
    public function expenseCategories(): HasMany
    {
        return $this->hasMany(ExpenseCategory::class, 'tenant_id');
    }
}
