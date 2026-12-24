import { blockBackground, releaseBackground } from './background.js'
import { syncRows } from './cheatsheet-rows.js'
import { isComposing, isReservedOverlayKey, isTyping } from './keymap.js'
import {
    legacyOverlay,
    onLegacyClick,
    onLegacyKeydown,
} from './legacy-overlay.js'
import { setSingleKeysEnabled, singleKeysEnabled } from './preferences.js'

// The cheatsheet the server renders on every page, in a Filament modal. The element is re-rendered per
// page, so it is always queried fresh.
const CHEATSHEET_ID = 'filament-shortcut-keys-cheatsheet'
const FILTER = '[data-fsk-filter]'
const SINGLE_KEYS_SWITCH = '[data-fsk-single-keys]'
const BACKDROP = '.fi-modal-window-ctn'

let lastFocused = null
let isBackdropPressed = false

function cheatsheet() {
    return document.getElementById(CHEATSHEET_ID)
}

function isOpen(element) {
    return element !== null && element.classList.contains('fi-modal-open')
}

function filterText(element) {
    return element.querySelector(FILTER)?.value ?? ''
}

function setFilter(element, text) {
    const filter = element.querySelector(FILTER)

    if (filter) {
        filter.value = text
    }

    syncRows(element, text)
}

// The markup always renders the switch on; the saved choice is only known in the browser.
function syncSwitch(element) {
    const toggle = element.querySelector(SINGLE_KEYS_SWITCH)

    if (toggle) {
        toggle.checked = singleKeysEnabled()
    }
}

function send(name) {
    window.dispatchEvent(
        new CustomEvent(name, { detail: { id: CHEATSHEET_ID } }),
    )
}

function open(element) {
    lastFocused = document.activeElement
    syncSwitch(element)
    setFilter(element, '')
    send('open-modal')
}

function close() {
    send('close-modal')
}

function isEmptyFilter(target) {
    return Boolean(target?.closest?.(FILTER)) && target.value === ''
}

// The page must never stay blocked behind a cheatsheet that is gone, so the state is checked on every
// key and press as well as on Filament's own close event.
function releaseUnlessOpen() {
    if (!isOpen(cheatsheet())) {
        releaseBackground()
    }
}

function onEscape(element, event) {
    // Filament listens for Escape on the window, where the first press would close this modal and, on
    // its older releases, every other open one as well.
    event.stopPropagation()

    if (isComposing(event)) {
        return
    }

    event.preventDefault()

    filterText(element) === '' ? close() : setFilter(element, '')
}

function onKeydown(event) {
    const legacy = legacyOverlay()

    if (legacy !== null) {
        onLegacyKeydown(legacy, event, syncSwitch)
        return
    }

    const element = cheatsheet()

    releaseUnlessOpen()

    if (element === null) {
        return
    }

    // The filter has focus from the moment the cheatsheet opens, so "?" must still close it from there
    // until there is text to add it to.
    if (
        isReservedOverlayKey(event) &&
        !isComposing(event) &&
        (!isTyping(event.target) || isEmptyFilter(event.target))
    ) {
        event.preventDefault()

        if (!event.repeat) {
            isOpen(element) ? close() : open(element)
        }
    } else if (event.key === 'Escape' && isOpen(element)) {
        onEscape(element, event)
    }
}

function isBackdrop(target) {
    const element = cheatsheet()

    return (
        isOpen(element) &&
        element.contains(target) &&
        target.closest(BACKDROP) === target
    )
}

// Filament's older releases ignore a backdrop click while a text field has focus, which the filter
// always has. A press that began inside the window is a text selection dragged out of it.
function onClick(event) {
    const legacy = legacyOverlay()

    if (legacy !== null) {
        onLegacyClick(legacy, event)
    } else if (isBackdropPressed && isBackdrop(event.target)) {
        close()
    }
}

// Older Filament releases send no id and dispatch from the modal itself.
function isFromCheatsheet(event, element) {
    return event.target === element || event.detail?.id === CHEATSHEET_ID
}

function onModalOpened(event) {
    const element = cheatsheet()

    if (element === null) {
        return
    }

    if (isFromCheatsheet(event, element)) {
        blockBackground(element)
    } else if (isOpen(element)) {
        // An action's modal can arrive after "?" was pressed. It opens underneath and takes focus, so
        // Enter would confirm something the user cannot see.
        lastFocused = null
        close()
    }
}

function onModalClosed(event) {
    if (event.detail?.id !== CHEATSHEET_ID) {
        return
    }

    releaseBackground()

    // The modal's focus trap still holds focus during this event and lets go right after it.
    const target = lastFocused
    lastFocused = null
    setTimeout(() => target?.focus?.({ preventScroll: true }), 0)
}

function onPointerPress(event) {
    releaseUnlessOpen()
    isBackdropPressed = isBackdrop(event.target)
}

function onNavigating() {
    releaseBackground()
    lastFocused = null
}

// A Livewire refresh puts back the server's markup, which hides no row and blocks nothing.
export function refreshOverlay() {
    const element = cheatsheet()

    releaseUnlessOpen()

    if (isOpen(element)) {
        syncRows(element, filterText(element))
        blockBackground(element)
    }
}

// Listeners live on the document so they survive Livewire navigation; the signal lets a newer
// evaluation of the bundle take them down.
export function initOverlay(signal, { onSingleKeysChange = () => {} } = {}) {
    const listen = (type, listener) =>
        document.addEventListener(type, listener, { signal })

    listen('keydown', onKeydown)
    listen('mousedown', onPointerPress)
    listen('click', onClick)
    listen('x-modal-opened', onModalOpened)
    listen('modal-closed', onModalClosed)
    listen('livewire:navigating', onNavigating)
    listen('input', (event) => {
        if (event.target?.closest?.(FILTER)) {
            syncRows(cheatsheet(), event.target.value)
        }
    })
    listen('change', (event) => {
        if (!event.target?.closest?.(SINGLE_KEYS_SWITCH)) {
            return
        }

        setSingleKeysEnabled(event.target.checked)
        onSingleKeysChange(event.target.checked)
    })
}
