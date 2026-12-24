// The dialog of releases up to 1.2, still in use where an app published the cheatsheet view. It is
// deprecated. Dropping support means deleting this file, its branches in overlay.js, its selector in
// keymap.js and the `overlay.close` translation.
import { isReservedOverlayKey, isTyping } from './keymap.js'
import { syncRows } from './cheatsheet-rows.js'

const LEGACY_ID = 'filament-shortcut-keys-overlay'
const FOCUSABLE =
    'a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])'

let lastFocused = null

export function legacyOverlay() {
    return document.getElementById(LEGACY_ID)
}

function isOpen(element) {
    return !element.hasAttribute('hidden')
}

function open(element, onOpen) {
    lastFocused = document.activeElement

    onOpen(element)
    syncRows(element)
    element.removeAttribute('hidden')
    element.querySelector(FOCUSABLE)?.focus()
}

function close(element) {
    element.setAttribute('hidden', '')
    lastFocused?.focus?.()
    lastFocused = null
}

function trapTab(element, event) {
    const focusables = [...element.querySelectorAll(FOCUSABLE)]

    if (focusables.length === 0) {
        return
    }

    const first = focusables[0]
    const last = focusables[focusables.length - 1]

    if (event.shiftKey && document.activeElement === first) {
        last.focus()
        event.preventDefault()
    } else if (!event.shiftKey && document.activeElement === last) {
        first.focus()
        event.preventDefault()
    }
}

export function onLegacyKeydown(element, event, onOpen) {
    if (isReservedOverlayKey(event) && !isTyping(event.target)) {
        event.preventDefault()
        isOpen(element) ? close(element) : open(element, onOpen)
        return
    }

    if (!isOpen(element)) {
        return
    }

    if (event.key === 'Escape') {
        event.preventDefault()
        close(element)
    } else if (event.key === 'Tab') {
        trapTab(element, event)
    }
}

export function onLegacyClick(element, event) {
    if (!isOpen(element)) {
        return
    }

    // The backdrop is the overlay root itself; a click on it (or the close button) dismisses.
    if (
        event.target === element ||
        event.target.closest('[data-fsk-overlay-close]')
    ) {
        close(element)
    }
}
