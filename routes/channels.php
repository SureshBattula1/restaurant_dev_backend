<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('kitchen-orders.{locationId}', function ($user, $locationId) {
    return (int) $user->location_id === (int) $locationId;
});

Broadcast::channel('order-updates.{locationId}', function ($user, $locationId) {
    return (int) $user->location_id === (int) $locationId;
});

Broadcast::channel('low-stock-alerts.{locationId}', function ($user, $locationId) {
    return (int) $user->location_id === (int) $locationId;
});

// Location-based channels
Broadcast::channel('location.{locationId}', function ($user, $locationId) {
    if ($user->isSuperAdmin()) {
        return true;
    }
    return (int) $user->location_id === (int) $locationId;
});

// Private location channels
Broadcast::channel('private-location.{locationId}.purchase-orders', function ($user, $locationId) {
    if ($user->isSuperAdmin()) {
        return true;
    }
    return (int) $user->location_id === (int) $locationId;
});

Broadcast::channel('private-location.{locationId}.expenses', function ($user, $locationId) {
    if ($user->isSuperAdmin()) {
        return true;
    }
    return (int) $user->location_id === (int) $locationId;
});

Broadcast::channel('private-location.{locationId}.transactions', function ($user, $locationId) {
    if ($user->isSuperAdmin()) {
        return true;
    }
    return (int) $user->location_id === (int) $locationId;
});

Broadcast::channel('private-location.{locationId}.attendance', function ($user, $locationId) {
    if ($user->isSuperAdmin()) {
        return true;
    }
    return (int) $user->location_id === (int) $locationId;
});

Broadcast::channel('private-location.{locationId}.salaries', function ($user, $locationId) {
    if ($user->isSuperAdmin()) {
        return true;
    }
    return (int) $user->location_id === (int) $locationId;
});

// Admin channels
Broadcast::channel('admin', function ($user) {
    return $user->isSuperAdmin();
});

Broadcast::channel('users', function ($user) {
    return $user->isSuperAdmin();
});

// Permission update channels
Broadcast::channel('user-permissions.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId || $user->isSuperAdmin();
});

Broadcast::channel('permission-updates', function ($user) {
    // All authenticated users can listen to permission updates
    return $user !== null;
});

