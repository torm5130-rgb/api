const API_BASE = '/api.php';

async function apiRequest(endpoint, method = 'GET', data = null) {
    const options = {
        method,
        credentials: 'include',
        headers: { 'Content-Type': 'application/json' }
    };
    if (data) {
        options.body = JSON.stringify(data);
    }
    const response = await fetch(`${API_BASE}/${endpoint}`, options);
    const result = await response.json();
    if (!response.ok) {
        throw new Error(result.message || 'Ошибка запроса');
    }
    return result;
}

async function addToCart(serviceId) {
    try {
        const result = await apiRequest('cart', 'POST', { action: 'add', service_id: serviceId });
        alert(result.message || 'Добавлено в корзину');
        return true;
    } catch (err) {
        alert(err.message);
        return false;
    }
}

async function updateCartItem(cartId, quantity) {
    try {
        await apiRequest('cart', 'POST', { action: 'update', cart_id: cartId, quantity });
        location.reload();
    } catch (err) {
        alert(err.message);
    }
}

async function deleteCartItem(cartId) {
    if (!confirm('Удалить товар?')) return;
    try {
        await apiRequest(`cart/${cartId}`, 'DELETE');
        location.reload();
    } catch (err) {
        alert(err.message);
    }
}

async function checkout() {
    try {
        const result = await apiRequest('cart', 'POST', { action: 'checkout' });
        alert('Заказ оформлен!');
        window.location.href = '/pages/orders.php?success=1';
    } catch (err) {
        alert(err.message);
    }
}