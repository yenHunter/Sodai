import { formatMoney, moneyOptions } from '../currency'

// The theme moves images and classes under the pointer, which makes the browser
// fire a mouseleave with no mouse movement behind it. Only a real move counts.
let pointerMovedSinceSwap = false

function init() {
    document.addEventListener('mousemove', handlePointerMove, true)
    document.addEventListener('mouseenter', handleSwap, true)
    document.addEventListener('click', handleSwap, true)
    document.addEventListener('focusin', handleSwap, true)
    document.addEventListener('mouseleave', handleReset, true)
    document.addEventListener('focusout', handleReset, true)

    // Lets end-to-end tests wait for the script instead of racing it.
    document.documentElement.dataset.cardSwatchReady = '1'
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init)
} else {
    init()
}

function handlePointerMove() {
    pointerMovedSinceSwap = true
}

function handleSwap(e) {
    const option = e.target.closest && e.target.closest('.product-swatch-option')
    if (!option) return

    const card = option.closest('.ec-product-inner')
    if (!card) return

    pointerMovedSinceSwap = false

    const priceWrap = card.querySelector('.product-card-price')
    const badge = card.querySelector('[data-price-badge]')

    // Cache the default price once, from current DOM state — safe to do here
    // since nothing else touches price before our handler runs.
    if (!card.dataset.defaultPrice && priceWrap) {
        card.dataset.defaultPrice = priceWrap.innerHTML
    }

    if (badge && card.dataset.defaultBadge === undefined) {
        card.dataset.defaultBadge = badge.textContent
        card.dataset.defaultBadgeHidden = badge.classList.contains('d-none') ? '1' : ''
    }

    const price = Number(option.dataset.price)
    const oldPrice = Number(option.dataset.oldPrice)

    if (priceWrap && price) {
        const currency = moneyOptions(priceWrap)
        priceWrap.innerHTML = (oldPrice && oldPrice !== price)
            ? `<span class="old-price">${formatMoney(oldPrice, currency)}</span><span class="new-price">${formatMoney(price, currency)}</span>`
            : `<span class="new-price">${formatMoney(price, currency)}</span>`
    }

    // The badge has to describe the price now on the card. Left on the entry
    // variant it would flag a discount over a full-price swatch.
    if (badge) {
        const percent = price && oldPrice > price
            ? Math.round(((oldPrice - price) / oldPrice) * 100)
            : 0
        badge.textContent = `${percent}%`
        badge.classList.toggle('d-none', percent <= 0)
    }
}

function handleReset(e) {
    const card = e.target.closest && e.target.closest('.ec-product-inner')
    if (!card) return
    // The theme moves classes and images under the pointer on hover, which can
    // fire a mouseleave with no related target. While the pointer is still on
    // the card, the swap must stand — otherwise price and badge flip back.
    if (card.matches(':hover')) return
    if (e.relatedTarget && card.contains(e.relatedTarget)) return
    if (e.type === 'mouseleave' && !pointerMovedSinceSwap) return

    const priceWrap = card.querySelector('.product-card-price')
    const badge = card.querySelector('[data-price-badge]')
    const img = card.querySelector('.ec-pro-image img.main-image')
    const swatchList = card.querySelector('.ec-opt-swatch')

    if (priceWrap && card.dataset.defaultPrice) {
        priceWrap.innerHTML = card.dataset.defaultPrice
    }

    if (badge && card.dataset.defaultBadge) {
        badge.textContent = card.dataset.defaultBadge
        badge.classList.toggle('d-none', card.dataset.defaultBadgeHidden === '1')
    }

    // Restore from the fixed data-default-thumb attribute rendered server-side
    // (the product's actual default variant thumbnail) rather than anything
    // captured at runtime — main.js's own image-swap handler fires on an
    // unrelated event (mouseover, bubbling) with no guaranteed order relative
    // to ours, so caching "whatever the image currently shows" is unreliable.
    if (img && swatchList && swatchList.dataset.defaultThumb) {
        img.setAttribute('src', swatchList.dataset.defaultThumb)
    }

    if (swatchList) {
        swatchList.querySelectorAll('li').forEach((el, i) => {
            el.classList.toggle('active', i === 0)
        })
    }
}