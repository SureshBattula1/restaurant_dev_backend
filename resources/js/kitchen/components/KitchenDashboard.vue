<template>
    <div class="kitchen-dashboard p-6">
        <h1 class="text-3xl font-bold mb-6">Kitchen Orders</h1>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <div
                v-for="order in orders"
                :key="order.id"
                class="order-card bg-white rounded-lg shadow p-4"
                :class="getStatusClass(order.status)"
            >
                <div class="flex justify-between items-start mb-2">
                    <h3 class="font-bold text-lg">{{ order.order_number }}</h3>
                    <span class="badge">{{ order.status }}</span>
                </div>
                
                <p class="text-sm text-gray-600 mb-2">Table: {{ order.table_number || 'N/A' }}</p>
                
                <div class="items-list mb-4">
                    <div
                        v-for="item in order.items"
                        :key="item.id"
                        class="item mb-2 p-2 bg-gray-50 rounded"
                    >
                        <p class="font-semibold">{{ item.item.name }}</p>
                        <p class="text-sm">Qty: {{ item.quantity }}</p>
                        <p v-if="item.special_instructions" class="text-xs text-blue-600">
                            Note: {{ item.special_instructions }}
                        </p>
                    </div>
                </div>
                
                <div class="actions flex gap-2">
                    <button
                        v-if="order.status === 'pending'"
                        @click="updateStatus(order.id, 'preparing')"
                        class="btn btn-primary"
                    >
                        Start Preparing
                    </button>
                    <button
                        v-if="order.status === 'preparing'"
                        @click="updateStatus(order.id, 'cooking')"
                        class="btn btn-warning"
                    >
                        Cooking
                    </button>
                    <button
                        v-if="order.status === 'cooking'"
                        @click="updateStatus(order.id, 'ready')"
                        class="btn btn-success"
                    >
                        Ready
                    </button>
                    <button
                        v-if="order.status === 'ready'"
                        @click="updateStatus(order.id, 'delivered')"
                        class="btn btn-info"
                    >
                        Delivered
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import { ref, onMounted, onUnmounted } from 'vue';
import Pusher from 'pusher-js';

export default {
    name: 'KitchenDashboard',
    setup() {
        const orders = ref([]);
        let pusher = null;
        let channel = null;

        const loadOrders = async () => {
            try {
                const response = await fetch('/api/kitchen/orders', {
                    headers: {
                        'Authorization': `Bearer ${localStorage.getItem('token')}`,
                    },
                });
                orders.value = await response.json();
            } catch (error) {
                console.error('Error loading orders:', error);
            }
        };

        const updateStatus = async (orderId, status) => {
            try {
                const response = await fetch(`/api/kitchen/orders/${orderId}/status`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${localStorage.getItem('token')}`,
                    },
                    body: JSON.stringify({ status }),
                });

                if (response.ok) {
                    await loadOrders();
                }
            } catch (error) {
                console.error('Error updating status:', error);
            }
        };

        const getStatusClass = (status) => {
            const classes = {
                pending: 'border-l-4 border-yellow-500',
                preparing: 'border-l-4 border-blue-500',
                cooking: 'border-l-4 border-orange-500',
                ready: 'border-l-4 border-green-500',
                delivered: 'border-l-4 border-gray-500',
            };
            return classes[status] || '';
        };

        onMounted(() => {
            loadOrders();

            // Setup Pusher for real-time updates
            if (window.Pusher) {
                pusher = new Pusher(import.meta.env.VITE_PUSHER_APP_KEY, {
                    cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER,
                });

                const locationId = 1; // Get from user context
                channel = pusher.subscribe(`kitchen-orders.${locationId}`);

                channel.bind('order.created', () => {
                    loadOrders();
                });

                channel.bind('order.status.changed', () => {
                    loadOrders();
                });
            }

            // Poll for updates every 5 seconds as fallback
            setInterval(loadOrders, 5000);
        });

        onUnmounted(() => {
            if (channel) {
                channel.unbind_all();
                pusher?.unsubscribe(`kitchen-orders.1`);
            }
        });

        return {
            orders,
            updateStatus,
            getStatusClass,
        };
    },
};
</script>

<style scoped>
.kitchen-dashboard {
    min-height: 100vh;
    background: #f5f5f5;
}

.order-card {
    transition: transform 0.2s;
}

.order-card:hover {
    transform: translateY(-2px);
}

.btn {
    @apply px-4 py-2 rounded font-semibold text-sm;
}

.btn-primary {
    @apply bg-blue-500 text-white hover:bg-blue-600;
}

.btn-warning {
    @apply bg-orange-500 text-white hover:bg-orange-600;
}

.btn-success {
    @apply bg-green-500 text-white hover:bg-green-600;
}

.btn-info {
    @apply bg-gray-500 text-white hover:bg-gray-600;
}

.badge {
    @apply px-2 py-1 rounded text-xs font-semibold uppercase;
}
</style>




