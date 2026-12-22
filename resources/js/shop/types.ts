export interface ShopAuthUser {
    id?: number;
    name: string;
    email: string;
    role: 'shop_owner';
    shopName?: string | null;
    shopLogo?: string | null;
    ownerName?: string | null;
    contactNo?: string | null;
    location?: string | null;
}

export interface ConnectedDistributor {
    shop_id: number;
    distributor_id: number;
    distributor_code: string;
    business_name: string;
    business_logo: string | null;
    industry: string;
    business_contact: string;
    business_email: string;
    location_address: string;
    shop_name: string;
    shop_status: 'approved' | 'pending' | 'suspended';
    credit_limit: number;
    credit_balance: number;
    available_credit: number;
    products_count: number;
    in_stock_count: number;
}

export interface CatalogProduct {
    id: number;
    name: string;
    barcode: string | null;
    product_code: string | null;
    category_id: number | null;
    category_name: string;
    brand_id: number | null;
    brand_name: string | null;
    size_with_dimension: string;
    description: string | null;
    images: string[];
    primary_image: string | null;
    wholesale_price: number;
    discount_percentage: number;
    net_wholesale_price: number;
    selling_packaging_type: string;
    packaging_label: string;
    items_per_pack: number;
    pack_selling_price: number;
    stock_quantity: number;
}

export interface CatalogCategory {
    id: number;
    name: string;
}

export interface CatalogBrand {
    id: number;
    name: string;
    logo: string | null;
}

export interface ShopOrderItem {
    id: number;
    product_id: number;
    product_name: string;
    unit_price: number;
    discount_percentage: number;
    quantity: number;
    line_total: number;
}

export interface ShopOrder {
    id: number;
    order_number: string;
    invoice_number: string | null;
    invoice_url: string | null;
    distributor_id: number;
    distributor_name: string;
    distributor_logo: string | null;
    shop_id: number;
    payment_method: 'cod' | 'credit';
    payment_status: 'unpaid' | 'partial' | 'paid';
    status:
        | 'pending'
        | 'accepted'
        | 'ready_for_delivery'
        | 'out_for_delivery'
        | 'delivered'
        | 'cancelled';
    subtotal: number;
    discount_total: number;
    total_amount: number;
    delivery_otp: string | null;
    sales_rep_name: string | null;
    sales_rep_phone: string | null;
    notes: string | null;
    created_at: string | null;
    created_at_human: string | null;
    accepted_at: string | null;
    ready_at: string | null;
    dispatched_at: string | null;
    delivered_at: string | null;
    items: ShopOrderItem[];
}

export interface ShopPaymentRecord {
    id: number;
    payment_reference: string;
    distributor_id: number;
    distributor_name: string;
    order_number: string | null;
    amount: number;
    payment_method: 'bank_transfer' | 'cash' | 'cheque';
    bank_slip_url: string | null;
    payment_date: string | null;
    status: 'pending' | 'approved' | 'rejected';
    notes: string | null;
}

export interface ShopReturnRecord {
    id: number;
    return_no: string;
    distributor_name: string;
    order_number: string | null;
    product_name: string;
    quantity: number;
    unit_price: number;
    total_amount: number;
    condition: 'resellable' | 'damaged' | 'expired';
    reason: string;
    return_date: string | null;
    status: 'pending' | 'approved' | 'rejected';
}

export interface OverviewSummary {
    connected_distributors: number;
    approved_distributors: number;
    total_orders: number;
    active_orders: number;
    out_for_delivery_count: number;
    total_credit_limit: number;
    total_credit_used: number;
    total_available_credit: number;
    pending_payments_count: number;
    shop_products_count?: number;
    low_stock_count?: number;
    total_shelf_units?: number;
}

export interface ShopStockLinkedDistributor {
    distributor_id: number;
    distributor_name: string;
    distributor_product_id: number;
    distributor_product_name: string;
    wholesale_price: number;
    distributor_stock: number;
    can_order: boolean;
}

export interface ShopStockBatchRecord {
    id: number;
    order_number: string;
    distributor_name: string;
    received_quantity: number;
    remaining_quantity: number;
    unit_cost: number;
    received_date: string | null;
    expiry_date: string | null;
}

export interface ShopStockMovementRecord {
    id: number;
    type: 'stock_in' | 'sale' | 'damage' | 'adjustment' | 'return_out' | 'merge';
    quantity_change: number;
    unit_price: number;
    reference: string | null;
    notes: string | null;
    created_at: string | null;
}

export interface ShopStockProduct {
    id: number;
    name: string;
    product_code: string | null;
    barcode: string | null;
    category_name: string;
    brand_name: string | null;
    size_with_dimension: string;
    image: string | null;
    stock_quantity: number;
    last_buying_cost: number;
    retail_price: number;
    profit_per_unit: number | null;
    low_stock_alert: number;
    is_low_stock: boolean;
    stock_value_cost: number;
    notes: string | null;
    linked_distributors: ShopStockLinkedDistributor[];
    batches: ShopStockBatchRecord[];
    recent_movements: ShopStockMovementRecord[];
}

export interface ShopStockSummary {
    total_products: number;
    total_units: number;
    stock_value_cost: number;
    low_stock_count: number;
    multi_distributor_count: number;
}

export interface CartItem {
    product: CatalogProduct;
    units: number;
    packs: number;
    quantity: number;
}

export function formatLkr(amount: number): string {
    return (
        'LKR ' +
        Number(amount || 0).toLocaleString('en-LK', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        })
    );
}

export function formatQty(val: number): string {
    const n = Number(val || 0);
    return Number.isInteger(n) ? String(n) : n.toFixed(2).replace(/\.?0+$/, '');
}
