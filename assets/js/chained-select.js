/**
 * Chained (dependent) drop-downs, driven by data attributes:
 *
 *   <select id="store_id" name="store_id"
 *           data-chain-parent="#factory_id"
 *           data-chain-url="/Aptech/master_library/store_locations/get-stores?factory_id="
 *           data-chain-value="location_id"
 *           data-chain-label="location_name">
 *       <option value="">Select Store</option>
 *   </select>
 *
 * When the parent changes, this select is emptied back to its first
 * (placeholder) option and disabled. If the parent now has a value, the
 * options are fetched from data-chain-url + that value (a JSON array of
 * objects) and the select is enabled again. Emptying a select fires its own
 * change event, so every select further down the chain resets as well.
 *
 * Loaded by layouts/form_page.twig; selects without data-chain-parent are
 * left alone.
 */
(function () {
    'use strict';

    function chain(child) {
        var parent = document.querySelector(child.dataset.chainParent);
        if (!parent) {
            return;
        }
        var placeholder = child.options.length ? child.options[0].cloneNode(true) : new Option('', '');

        parent.addEventListener('change', function () {
            child.innerHTML = '';
            child.appendChild(placeholder.cloneNode(true));
            child.disabled = true;
            child.dispatchEvent(new Event('change'));

            if (!parent.value) {
                return;
            }
            fetch(child.dataset.chainUrl + encodeURIComponent(parent.value), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(function (response) { return response.json(); })
                .then(function (items) {
                    items.forEach(function (item) {
                        child.appendChild(new Option(item[child.dataset.chainLabel], item[child.dataset.chainValue]));
                    });
                    child.disabled = false;
                })
                .catch(function (error) {
                    console.error('Could not load options for #' + child.id, error);
                });
        });
    }

    document.querySelectorAll('select[data-chain-parent]').forEach(chain);
})();
