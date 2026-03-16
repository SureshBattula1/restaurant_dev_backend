import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.data('pos', () => ({
    cart: [],
    items: [],
    categories: [],
    selectedCategory: null,
    searchQuery: '',
    customer: null,
    tableNumber: null,
    discountAmount: 0,
    discountType: 'percentage',

    init() {
        this.loadItems();
        this.loadCategories();
    },

    async loadItems() {
        try {
            const response = await fetch('/api/pos/items');
            this.items = await response.json();
        } catch (error) {
            console.error('Error loading items:', error);
        }
    },

    async loadCategories() {
        // Load categories logic
    },

    addToCart(item) {
        const existingItem = this.cart.find(cartItem => cartItem.id === item.id);
        if (existingItem) {
            existingItem.quantity += 1;
        } else {
            this.cart.push({
                id: item.id,
                name: item.name,
                price: item.selling_price,
                quantity: 1,
                tax_rate: item.tax_rate,
            });
        }
    },

    removeFromCart(index) {
        this.cart.splice(index, 1);
    },

    get cartTotal() {
        return this.cart.reduce((total, item) => {
            const itemTotal = item.price * item.quantity;
            const tax = (itemTotal * item.tax_rate) / 100;
            return total + itemTotal + tax;
        }, 0);
    },

    async processSale() {
        const saleData = {
            customer_id: this.customer?.id,
            table_number: this.tableNumber,
            items: this.cart.map(item => ({
                item_id: item.id,
                quantity: item.quantity,
                unit_price: item.price,
                tax_rate: item.tax_rate,
            })),
            discount_amount: this.discountAmount,
            discount_type: this.discountType,
        };

        try {
            const response = await fetch('/api/pos/sales', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${localStorage.getItem('token')}`,
                },
                body: JSON.stringify(saleData),
            });

            if (response.ok) {
                const result = await response.json();
                alert('Sale created successfully!');
                this.cart = [];
            }
        } catch (error) {
            console.error('Error processing sale:', error);
        }
    },
}));

Alpine.start();




