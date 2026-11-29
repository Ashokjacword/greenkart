<?php

function gk_delivery_parse_rate($value)
{
    $value = str_replace(['₹', ',', ' '], '', trim((string) $value));
    if (!preg_match('/^\d+(\.\d{1,2})?$/', $value)) {
        return null;
    }
    $rate = round((float) $value, 2);
    if ($rate < 0 || $rate > 10000) {
        return null;
    }
    return number_format($rate, 2, '.', '');
}

function gk_delivery_settings()
{
    $content = gk_site_content();
    $parsed = gk_delivery_parse_rate($content['delivery_per_km'] ?? 5);
    $rate = $parsed === null ? 5.0 : (float) $parsed;
    $min = (int) ($content['delivery_min_charge'] ?? 0);
    $max = (int) ($content['delivery_max_charge'] ?? 0);
    if ($min < 0) {
        $min = 0;
    }
    if ($max < 0) {
        $max = 0;
    }
    return [
        'enabled' => (int) ($content['delivery_distance_enabled'] ?? 1) === 1,
        'rate' => $rate,
        'min' => $min,
        'max' => $max,
    ];
}

function gk_delivery_shops()
{
    $pdo = gk_db();
    if (!$pdo) {
        return [];
    }
    $shops = [];
    $rows = $pdo->query('SELECT id, shop_name, shop_address, shop_latitude, shop_longitude FROM shop_address ORDER BY id ASC')->fetchAll();
    foreach ($rows as $row) {
        [$lat, $lng] = gk_member_coordinates($row['shop_latitude'] ?? null, $row['shop_longitude'] ?? null);
        $name = trim((string) ($row['shop_name'] ?? ''));
        $address = trim((string) ($row['shop_address'] ?? ''));
        if ($lat === null || $lng === null || $name === '' || $address === '') {
            continue;
        }
        $shops[] = [
            'id' => (int) $row['id'],
            'name' => $name,
            'address' => $address,
            'latitude' => $lat,
            'longitude' => $lng,
        ];
    }
    return $shops;
}

function gk_delivery_haversine_km($lat1, $lng1, $lat2, $lng2)
{
    $earth = 6371.0088;
    $lat1 = deg2rad((float) $lat1);
    $lng1 = deg2rad((float) $lng1);
    $lat2 = deg2rad((float) $lat2);
    $lng2 = deg2rad((float) $lng2);
    $dLat = $lat2 - $lat1;
    $dLng = $lng2 - $lng1;
    $a = sin($dLat / 2) ** 2 + cos($lat1) * cos($lat2) * sin($dLng / 2) ** 2;
    $a = min(1.0, max(0.0, $a));
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return $earth * $c;
}

function gk_delivery_billable_km($kilometers)
{
    $kilometers = round((float) $kilometers, 3);
    if ($kilometers <= 0) {
        return 0;
    }
    return (int) ceil($kilometers - 0.0000001);
}

function gk_delivery_km_label($kilometers)
{
    $text = number_format(round((float) $kilometers, 3), 3, '.', '');
    $text = rtrim(rtrim($text, '0'), '.');
    return $text === '' ? '0' : $text;
}

function gk_delivery_charge($billableKm, $settings)
{
    $billableKm = max(0, (int) $billableKm);
    $chargePaise = $billableKm * (int) round(((float) $settings['rate']) * 100);
    $minPaise = max(0, (int) $settings['min']) * 100;
    $maxPaise = max(0, (int) $settings['max']) * 100;
    if ($minPaise > 0 && $chargePaise < $minPaise) {
        $chargePaise = $minPaise;
    }
    if ($maxPaise > 0 && $chargePaise > $maxPaise) {
        $chargePaise = $maxPaise;
    }
    return $chargePaise / 100;
}

function gk_delivery_money($amount)
{
    $amount = round((float) $amount, 2);
    if (abs($amount - round($amount)) < 0.001) {
        return '₹' . number_format($amount, 0);
    }
    return '₹' . number_format($amount, 2);
}

function gk_delivery_rate_text($rate)
{
    return '₹' . number_format((float) $rate, 2) . ' per KM';
}

function gk_delivery_quote($latitude, $longitude, $subtotal)
{
    $settings = gk_delivery_settings();
    $subtotal = round((float) $subtotal, 2);
    $base = [
        'ok' => false,
        'enabled' => $settings['enabled'],
        'needs_location' => false,
        'message' => '',
        'subtotal' => $subtotal,
        'charge' => null,
        'total' => null,
        'rate' => $settings['rate'],
        'min' => $settings['min'],
        'max' => $settings['max'],
        'latitude' => null,
        'longitude' => null,
        'shop_id' => null,
        'shop_name' => '',
        'shop_address' => '',
        'shop_latitude' => null,
        'shop_longitude' => null,
        'distance_km' => null,
        'billable_km' => null,
    ];
    if (!$settings['enabled']) {
        $base['ok'] = true;
        $base['charge'] = 0;
        $base['total'] = $subtotal;
        $base['message'] = 'Distance-based delivery charges are turned off.';
        return $base;
    }
    [$lat, $lng] = gk_member_coordinates($latitude, $longitude);
    if ($lat === null || $lng === null) {
        $base['needs_location'] = true;
        $base['message'] = 'Location is required to calculate delivery charges. Allow location access to continue.';
        return $base;
    }
    $shops = gk_delivery_shops();
    if (!$shops) {
        $base['latitude'] = $lat;
        $base['longitude'] = $lng;
        $base['message'] = 'No shop location is available, so the delivery charge cannot be calculated.';
        return $base;
    }
    $nearest = null;
    foreach ($shops as $shop) {
        $km = gk_delivery_haversine_km($lat, $lng, $shop['latitude'], $shop['longitude']);
        $meters = (int) round($km * 1000);
        if ($nearest === null || $meters < $nearest['meters'] || ($meters === $nearest['meters'] && $shop['id'] < $nearest['id'])) {
            $nearest = $shop;
            $nearest['km'] = $km;
            $nearest['meters'] = $meters;
        }
    }
    $distance = round($nearest['km'], 3);
    $billable = gk_delivery_billable_km($distance);
    $charge = gk_delivery_charge($billable, $settings);
    $base['ok'] = true;
    $base['message'] = '';
    $base['charge'] = $charge;
    $base['total'] = round($subtotal + $charge, 2);
    $base['latitude'] = $lat;
    $base['longitude'] = $lng;
    $base['shop_id'] = $nearest['id'];
    $base['shop_name'] = $nearest['name'];
    $base['shop_address'] = $nearest['address'];
    $base['shop_latitude'] = $nearest['latitude'];
    $base['shop_longitude'] = $nearest['longitude'];
    $base['distance_km'] = $distance;
    $base['billable_km'] = $billable;
    return $base;
}

function gk_delivery_customer_point()
{
    $user = gk_user();
    if (is_array($user) && !empty($user['email'])) {
        $member = gk_find_member_by_email($user['email']);
        if ($member && $member['latitude'] !== null && $member['longitude'] !== null) {
            return [
                'latitude' => $member['latitude'],
                'longitude' => $member['longitude'],
            ];
        }
    }
    $saved = $_SESSION['gk_delivery_location'] ?? null;
    if (!is_array($saved)) {
        return null;
    }
    [$lat, $lng] = gk_member_coordinates($saved['latitude'] ?? null, $saved['longitude'] ?? null);
    if ($lat === null || $lng === null) {
        return null;
    }
    return ['latitude' => $lat, 'longitude' => $lng];
}

function gk_delivery_for_cart()
{
    $subtotal = 0;
    foreach (gk_cart_items() as $item) {
        $subtotal += $item['line'];
    }
    $point = gk_delivery_customer_point();
    if (!$point) {
        return gk_delivery_quote(null, null, $subtotal);
    }
    return gk_delivery_quote($point['latitude'], $point['longitude'], $subtotal);
}

function gk_delivery_remember_member($latitude, $longitude)
{
    $user = gk_user();
    if (!is_array($user) || empty($user['email'])) {
        return;
    }
    $member = gk_find_member_by_email($user['email']);
    if (!$member || $member['latitude'] !== null || $member['longitude'] !== null) {
        return;
    }
    $pdo = gk_db();
    if (!$pdo) {
        return;
    }
    $stmt = $pdo->prepare(
        'UPDATE members SET latitude = ?, longitude = ? WHERE id = ? AND latitude IS NULL AND longitude IS NULL'
    );
    $stmt->execute([$latitude, $longitude, (int) $member['id']]);
}

function gk_delivery_public($quote)
{
    $ready = !empty($quote['ok']) && !empty($quote['enabled']) && !empty($quote['shop_name']);
    $location = '';
    if (!empty($quote['latitude']) && !empty($quote['longitude'])) {
        $location = $quote['latitude'] . ', ' . $quote['longitude'];
    }
    return [
        'ok' => !empty($quote['ok']),
        'enabled' => !empty($quote['enabled']),
        'needs_location' => !empty($quote['needs_location']),
        'message' => (string) ($quote['message'] ?? ''),
        'location' => $location,
        'shop_name' => $ready ? (string) $quote['shop_name'] : '',
        'shop_address' => $ready ? (string) $quote['shop_address'] : '',
        'distance' => $ready ? gk_delivery_km_label($quote['distance_km']) . ' KM' : '',
        'billable' => $ready ? (int) $quote['billable_km'] . ' KM' : '',
        'rate' => gk_delivery_rate_text($quote['rate'] ?? 0),
        'delivery' => !empty($quote['ok']) ? gk_delivery_money($quote['charge']) : '',
        'subtotal' => gk_money($quote['subtotal'] ?? 0),
        'total' => !empty($quote['ok']) ? gk_delivery_money($quote['total']) : '',
    ];
}

function gk_delivery_script()
{
    ?>
    <script>
    (function () {
        var box = document.getElementById("delivery-totals");
        if (!box || box.getAttribute("data-state") !== "need" || !window.fetch) {
            return;
        }
        var message = document.getElementById("delivery-message");
        var button = document.querySelector(".checkout-layout button[type=submit]");
        if (button) {
            button.disabled = true;
        }
        var show = function (text) {
            if (message) {
                message.textContent = text;
            }
        };
        var fill = function (data) {
            var map = {
                "delivery-location": data.location,
                "delivery-shop": data.shop_name,
                "delivery-shop-address": data.shop_address,
                "delivery-distance": data.distance,
                "delivery-billable": data.billable,
                "delivery-rate": data.rate,
                "delivery-charge": data.delivery,
                "delivery-subtotal": data.subtotal,
                "delivery-total": data.total
            };
            Object.keys(map).forEach(function (id) {
                var node = document.getElementById(id);
                if (node) {
                    node.textContent = map[id] || "—";
                }
            });
            show(data.message || "");
            if (data.ok && button) {
                button.disabled = false;
            }
        };
        if (!navigator.geolocation) {
            show("Location is unavailable in this browser, so the delivery charge cannot be calculated.");
            return;
        }
        navigator.geolocation.getCurrentPosition(function (position) {
            var body = new FormData();
            body.set("action", "delivery_location");
            body.set("latitude", String(position.coords.latitude));
            body.set("longitude", String(position.coords.longitude));
            fetch(window.location.pathname, {
                method: "POST",
                body: body,
                credentials: "same-origin",
                headers: { "Accept": "application/json" }
            }).then(function (response) {
                return response.json();
            }).then(fill).catch(function () {
                show("Location is required to calculate delivery charges. Please try again.");
            });
        }, function (error) {
            var text = "Location is required to calculate delivery charges. Allow location access and try again.";
            if (error && error.code === 2) {
                text = "Your location is unavailable, so the delivery charge cannot be calculated.";
            }
            if (error && error.code === 3) {
                text = "Finding your location timed out. Delivery charges need your location. Try again.";
            }
            show(text);
        }, { enableHighAccuracy: false, timeout: 8000, maximumAge: 0 });
    })();
    </script>
    <?php
}
