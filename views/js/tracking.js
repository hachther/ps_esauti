/**
 * eSauti Front-office Tracking
 */

(function() {
    'use strict';

    // Get or create visitor ID
    function getVisitorId() {
        var cookieName = 'esauti_visitor_id';
        var visitorId = getCookie(cookieName);

        if (!visitorId) {
            visitorId = 'vis_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
            setCookie(cookieName, visitorId, 365);
        }

        return visitorId;
    }

    // Get cookie value
    function getCookie(name) {
        var value = "; " + document.cookie;
        var parts = value.split("; " + name + "=");
        if (parts.length == 2) return parts.pop().split(";").shift();
        return null;
    }

    // Set cookie
    function setCookie(name, value, days) {
        var expires = "";
        if (days) {
            var date = new Date();
            date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
            expires = "; expires=" + date.toUTCString();
        }
        document.cookie = name + "=" + (value || "") + expires + "; path=/; SameSite=Lax";
    }

    // Store UTM parameters
    function storeUtmParams() {
        var utmParams = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];
        var urlParams = new URLSearchParams(window.location.search);

        utmParams.forEach(function(param) {
            if (urlParams.has(param)) {
                setCookie('esauti_' + param, urlParams.get(param), 30);
            }
        });
    }

    // Track event via AJAX
    function trackEvent(eventType, data) {
        if (typeof esauti_ajax_url === 'undefined') {
            return;
        }

        var payload = {
            action: 'track',
            event_type: eventType,
            visitor_id: getVisitorId(),
            data: data,
            url: window.location.href,
            referrer: document.referrer
        };

        // Send via beacon if available (non-blocking)
        if (navigator.sendBeacon) {
            var formData = new FormData();
            for (var key in payload) {
                formData.append(key, typeof payload[key] === 'object' ? JSON.stringify(payload[key]) : payload[key]);
            }
            navigator.sendBeacon(esauti_ajax_url, formData);
        } else {
            // Fallback to AJAX
            var xhr = new XMLHttpRequest();
            xhr.open('POST', esauti_ajax_url, true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.send(new URLSearchParams(payload).toString());
        }
    }

    // Track product view
    function trackProductView() {
        var productContainer = document.querySelector('[data-product-id]');
        if (!productContainer) return;

        var productId = productContainer.getAttribute('data-product-id');
        var productName = document.querySelector('.product-title, h1[itemprop="name"]');

        if (productId) {
            trackEvent('product.viewed', {
                product_id: productId,
                product_name: productName ? productName.textContent.trim() : null
            });
        }
    }

    // Track category view
    function trackCategoryView() {
        var categoryContainer = document.querySelector('[data-category-id]');
        if (!categoryContainer) return;

        var categoryId = categoryContainer.getAttribute('data-category-id');
        var categoryName = document.querySelector('.category-title, h1');

        if (categoryId) {
            trackEvent('category.viewed', {
                category_id: categoryId,
                category_name: categoryName ? categoryName.textContent.trim() : null
            });
        }
    }

    // Track search
    function trackSearch() {
        var searchInput = document.querySelector('input[name="s"], input[name="search_query"]');
        if (!searchInput) return;

        var urlParams = new URLSearchParams(window.location.search);
        var searchQuery = urlParams.get('s') || urlParams.get('search_query');

        if (searchQuery) {
            trackEvent('search.performed', {
                query: searchQuery
            });
        }
    }

    // Track add to cart
    function trackAddToCart() {
        // Listen for add to cart button clicks
        document.addEventListener('click', function(e) {
            var addToCartBtn = e.target.closest('.add-to-cart, button[data-button-action="add-to-cart"]');
            if (!addToCartBtn) return;

            var productId = addToCartBtn.getAttribute('data-id-product') ||
                           addToCartBtn.closest('[data-product-id]')?.getAttribute('data-product-id');

            if (productId) {
                trackEvent('product.added_to_cart', {
                    product_id: productId
                });
            }
        });
    }

    // Initialize tracking
    function init() {
        if (typeof esauti_track_browse === 'undefined' || !esauti_track_browse) {
            return;
        }

        // Store UTM parameters
        storeUtmParams();

        // Initialize visitor ID
        getVisitorId();

        // Track page views based on page type
        if (document.body.classList.contains('product')) {
            trackProductView();
        } else if (document.body.classList.contains('category')) {
            trackCategoryView();
        } else if (window.location.search.match(/search_query|controller=search/)) {
            trackSearch();
        }

        // Track add to cart
        trackAddToCart();
    }

    // Run when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

