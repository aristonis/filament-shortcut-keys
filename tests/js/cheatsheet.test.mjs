import assert from 'node:assert/strict'
import { afterEach, describe, it } from 'node:test'

import { initOverlay, refreshOverlay } from '../../resources/js/overlay.js'
import {
    createElement,
    createKeyEvent,
    installDocument,
    installWindow,
    restoreGlobals,
} from './support/dom.mjs'

const CHEATSHEET_ID = 'filament-shortcut-keys-cheatsheet'
const FILTER = '[data-fsk-filter]'
const NO_MATCHES = '[data-fsk-no-matches]'
const MESSAGE = 'No shortcuts match your search.'
const nextTask = () => new Promise((resolve) => setTimeout(resolve, 0))
const REJECT = '[wire\\:key*=".actions.reject."]'

// Closing hands focus back on a timer, which must not fire inside the next test.
afterEach(async () => {
    await nextTask()
    restoreGlobals()
})

function row(label, presence = null) {
    return createElement({
        attributes: presence ? { 'data-fsk-presence': presence } : {},
        selectors: {
            '[data-fsk-label]': createElement({ textContent: label }),
        },
    })
}

// How a Filament modal reports that it opened: recent releases send its id from the document, older ones
// send no id from the modal itself.
const OPENED_FROM_DOCUMENT = () => ({
    target: document,
    detail: { id: CHEATSHEET_ID },
})
const OPENED_FROM_MODAL = (modal) => ({ target: modal, detail: {} })

/**
 * Filament's modal as the plugin sees it: it opens and closes on window events, marks itself with a
 * class, and reports both on the document.
 */
function page({
    groups = [[row('Orders')]],
    onPage = {},
    openedEvent = OPENED_FROM_DOCUMENT,
} = {}) {
    const filter = createElement({
        tagName: 'INPUT',
        type: 'search',
        matches: [FILTER],
    })
    filter.value = ''
    const noMatches = createElement({
        attributes: { 'data-fsk-no-matches': MESSAGE },
    })
    const sections = groups.map((rows) =>
        createElement({ selectors: { '.fsk-row': rows } }),
    )
    const modal = createElement({
        selectors: {
            [FILTER]: filter,
            [NO_MATCHES]: noMatches,
            '.fsk-group': sections,
        },
    })
    const backdrop = createElement({ matches: ['.fi-modal-window-ctn'] })
    modal.appendChild(backdrop)

    const main = createElement({ tagName: 'MAIN' })
    const sidebar = createElement({ tagName: 'ASIDE' })
    // Filament mounts its notifications in a wrapper that carries no class of its own.
    const toasts = createElement({ matches: ['.fi-no'] })
    const notifications = createElement({ selectors: { '.fi-no': toasts } })
    notifications.appendChild(toasts)
    const button = createElement({ tagName: 'BUTTON' })
    const body = createElement({ tagName: 'BODY' })
    main.appendChild(button)
    main.appendChild(modal)
    body.appendChild(sidebar)
    body.appendChild(main)
    body.appendChild(notifications)

    const document = installDocument({
        elementsById: { [CHEATSHEET_ID]: modal },
        selectors: onPage,
        activeElement: button,
    })
    document.body = body

    installWindow({
        dispatchEvent({ type, detail }) {
            if (detail.id !== CHEATSHEET_ID) {
                return
            }

            const opening = type === 'open-modal'
            modal.classList.toggle('fi-modal-open', opening)
            opening
                ? document.dispatch('x-modal-opened', openedEvent(modal))
                : document.dispatch('modal-closed', { target: modal, detail })
        },
    })
    initOverlay()

    return {
        document,
        modal,
        backdrop,
        filter,
        noMatches,
        sections,
        button,
        sidebar,
        notifications,
        isOpen: () => modal.classList.contains('fi-modal-open'),
        type(text) {
            filter.value = text
            document.dispatch('input', { target: filter })
        },
        press(overrides) {
            return document.dispatch('keydown', keydown(overrides))
        },
    }
}

function keydown(overrides = {}) {
    return createKeyEvent({
        propagationStopped: false,
        stopPropagation() {
            this.propagationStopped = true
        },
        ...overrides,
    })
}

const QUESTION_MARK = { code: 'Slash', key: '?', shiftKey: true }
const ESCAPE = { code: 'Escape', key: 'Escape' }
const isShown = (element) => !element.hasAttribute('hidden')
const isInert = (element) => element.hasAttribute('inert')

describe('the cheatsheet in a Filament modal', () => {
    it('opens and closes on "?"', () => {
        const { press, isOpen } = page()

        press(QUESTION_MARK)
        assert.equal(isOpen(), true)

        press(QUESTION_MARK)
        assert.equal(isOpen(), false)
    })

    it('does not flicker while "?" is held down', () => {
        const { press, isOpen, filter } = page()

        press(QUESTION_MARK)
        const held = press({ ...QUESTION_MARK, repeat: true, target: filter })

        assert.equal(isOpen(), true)
        assert.equal(held.defaultPrevented, true)
    })

    it('stays closed when "?" is typed into a field of the page', () => {
        const { press, isOpen } = page()

        const event = press({
            ...QUESTION_MARK,
            target: createElement({ tagName: 'INPUT' }),
        })

        assert.equal(isOpen(), false)
        assert.equal(event.defaultPrevented, false)
    })

    it('closes on "?" from the filter while the filter is empty', () => {
        const { press, isOpen, filter } = page()

        press(QUESTION_MARK)
        press({ ...QUESTION_MARK, target: filter })

        assert.equal(isOpen(), false)
    })

    it('lets "?" be typed once the filter has text', () => {
        const { press, isOpen, filter, type } = page()

        press(QUESTION_MARK)
        type('ord')
        const event = press({ ...QUESTION_MARK, target: filter })

        assert.equal(isOpen(), true)
        assert.equal(event.defaultPrevented, false)
    })

    it('clears the filter on the first Escape and closes on the second', () => {
        const orders = row('Orders')
        const users = row('Users')
        const { press, isOpen, filter, type } = page({
            groups: [[orders, users]],
        })

        press(QUESTION_MARK)
        type('ord')
        press({ ...ESCAPE, target: filter })

        assert.equal(isOpen(), true)
        assert.equal(filter.value, '')
        assert.equal(isShown(users), true)

        press({ ...ESCAPE, target: filter })
        assert.equal(isOpen(), false)
    })

    it('keeps Escape from any other open modal', () => {
        const { press } = page()

        press(QUESTION_MARK)

        assert.equal(press(ESCAPE).propagationStopped, true)
    })

    it('leaves Escape to the page while closed', () => {
        const { press } = page()

        const event = press(ESCAPE)

        assert.equal(event.defaultPrevented, false)
        assert.equal(event.propagationStopped, false)
    })

    for (const [browser, composing] of [
        ['most browsers', { isComposing: true }],
        ['Safari', { isComposing: false, keyCode: 229 }],
    ]) {
        it(`leaves Escape to an input method that is composing (${browser})`, () => {
            const { press, isOpen, filter, type } = page()

            press(QUESTION_MARK)
            type('ord')
            const event = press({ ...ESCAPE, target: filter, ...composing })

            // Filament's own listener would close the modal, so the key must not travel on to it.
            assert.equal(event.propagationStopped, true)
            assert.equal(event.defaultPrevented, false)
            assert.equal(isOpen(), true)
            assert.equal(filter.value, 'ord')
        })
    }

    it('closes on a backdrop click', () => {
        const { press, document, backdrop, isOpen } = page()

        press(QUESTION_MARK)
        document.dispatch('mousedown', { target: backdrop })
        document.dispatch('click', { target: backdrop })

        assert.equal(isOpen(), false)
    })

    it('stays open when a text selection ends on the backdrop', () => {
        const { press, document, backdrop, filter, isOpen } = page()

        press(QUESTION_MARK)
        document.dispatch('mousedown', { target: filter })
        document.dispatch('click', { target: backdrop })

        assert.equal(isOpen(), true)
    })
})

describe('the filter', () => {
    it('shows only the rows whose label contains the text', () => {
        const orders = row('Orders')
        const users = row('Users')
        const { press, type } = page({ groups: [[orders, users]] })

        press(QUESTION_MARK)
        type('ORD')

        assert.equal(isShown(orders), true)
        assert.equal(isShown(users), false)
    })

    it('ignores accents on both sides', () => {
        const editions = row('Éditions')
        const { press, type } = page({ groups: [[editions]] })

        press(QUESTION_MARK)
        type('edit')
        assert.equal(isShown(editions), true)

        type('ÉDIT')
        assert.equal(isShown(editions), true)
    })

    it('ignores hamza and vowel marks in Arabic on both sides', () => {
        const manage = row('إدارة الاختصارات')
        const nextRow = row('الانتقال إلى الصف التالي')
        const { press, type } = page({ groups: [[manage], [nextRow]] })

        press(QUESTION_MARK)
        type('ادارة')
        assert.equal(isShown(manage), true)
        assert.equal(isShown(nextRow), false)

        type('الصفّ')
        assert.equal(isShown(manage), false)
        assert.equal(isShown(nextRow), true)
    })

    it('hides a group with no match and keeps the others', () => {
        const { press, type, sections } = page({
            groups: [[row('Orders')], [row('Users')]],
        })

        press(QUESTION_MARK)
        type('users')

        assert.equal(isShown(sections[0]), false)
        assert.equal(isShown(sections[1]), true)
    })

    it('never shows a row whose control is not on the page', () => {
        const reject = row('Reject', REJECT)
        const { press, type } = page({ groups: [[reject]] })

        press(QUESTION_MARK)
        type('reject')

        assert.equal(isShown(reject), false)
    })

    it('finds a row whose table loaded between two opens', () => {
        const reject = row('Reject', REJECT)
        const onPage = {}
        const { press, type } = page({ groups: [[reject]], onPage })

        press(QUESTION_MARK)
        press(QUESTION_MARK)
        onPage[REJECT] = createElement()
        press(QUESTION_MARK)
        type('rej')

        assert.equal(isShown(reject), true)
    })

    it('says so when nothing matches, and stops saying it on a match', () => {
        const { press, type, noMatches } = page()

        press(QUESTION_MARK)
        type('zzz')
        assert.equal(noMatches.textContent, MESSAGE)

        type('ord')
        assert.equal(noMatches.textContent, '')
    })

    it('starts empty on every open', () => {
        const orders = row('Orders')
        const { press, type, filter } = page({ groups: [[orders]] })

        press(QUESTION_MARK)
        type('zzz')
        press(ESCAPE)
        press(ESCAPE)
        filter.value = 'left over'
        press(QUESTION_MARK)

        assert.equal(filter.value, '')
        assert.equal(isShown(orders), true)
    })
})

describe('the page behind the cheatsheet', () => {
    it('cannot be reached while it is open, and can again once it closes', () => {
        const { press, sidebar, button, modal } = page()

        press(QUESTION_MARK)
        assert.equal(isInert(sidebar), true)
        assert.equal(isInert(button), true)
        assert.equal(isInert(modal), false)

        press(QUESTION_MARK)
        assert.equal(isInert(sidebar), false)
        assert.equal(isInert(button), false)
    })

    it('keeps notifications within reach', () => {
        const { press, notifications } = page()

        press(QUESTION_MARK)

        assert.equal(isInert(notifications), false)
    })

    it('leaves alone what the page itself made inert', () => {
        const { press, sidebar } = page()
        sidebar.setAttribute('inert', '')

        press(QUESTION_MARK)
        press(QUESTION_MARK)

        assert.equal(isInert(sidebar), true)
    })

    it('is blocked on Filament releases that report no modal id', () => {
        const { press, sidebar, isOpen } = page({
            openedEvent: OPENED_FROM_MODAL,
        })

        press(QUESTION_MARK)

        assert.equal(isOpen(), true)
        assert.equal(isInert(sidebar), true)
    })

    it('is not blocked when another modal opens', () => {
        const { document, sidebar } = page()

        document.dispatch('x-modal-opened', {
            target: document,
            detail: { id: 'another-modal' },
        })

        assert.equal(isInert(sidebar), false)
    })

    for (const [release, anotherModal] of [
        [
            'recent',
            () => ({ target: document, detail: { id: 'another-modal' } }),
        ],
        ['older', () => ({ target: createElement(), detail: {} })],
    ]) {
        it(`gives way to a modal that opens over the page (${release} Filament)`, async () => {
            const { press, document, button, sidebar, isOpen } = page()
            const confirm = createElement({ tagName: 'BUTTON' })

            press(QUESTION_MARK)
            document.dispatch('x-modal-opened', anotherModal())
            confirm.focus()
            await nextTask()

            assert.equal(isOpen(), false)
            assert.equal(isInert(sidebar), false)
            assert.equal(document.activeElement, confirm)
            assert.equal(button.focusCalls, 0)
        })
    }

    it('is released on the next key or press when the close went unreported', () => {
        for (const act of [
            ({ press }) => press({ code: 'KeyA', key: 'a' }),
            ({ document, button }) =>
                document.dispatch('mousedown', { target: button }),
            () => refreshOverlay(),
        ]) {
            const sheet = page()
            sheet.press(QUESTION_MARK)
            sheet.modal.classList.toggle('fi-modal-open', false)

            act(sheet)

            assert.equal(isInert(sheet.sidebar), false)
        }
    })

    it('gets its focus back on close', async () => {
        const { press, document, button, filter } = page()

        press(QUESTION_MARK)
        filter.focus()
        press(QUESTION_MARK)
        await nextTask()

        assert.equal(document.activeElement, button)
    })

    it('is released before Livewire navigates away', () => {
        const { press, document, sidebar } = page()

        press(QUESTION_MARK)
        document.dispatch('livewire:navigating', {})

        assert.equal(isInert(sidebar), false)
    })
})

describe('a Livewire refresh under the cheatsheet', () => {
    it('keeps the filter and the page behind it as they were', () => {
        const orders = row('Orders')
        const users = row('Users')
        const { press, type, filter, button } = page({
            groups: [[orders, users]],
        })
        press(QUESTION_MARK)
        type('ord')

        // The server's markup carries neither attribute, so a morph strips both.
        users.removeAttribute('hidden')
        button.removeAttribute('inert')
        refreshOverlay()

        assert.equal(filter.value, 'ord')
        assert.equal(isShown(users), false)
        assert.equal(isInert(button), true)

        press(ESCAPE)
        press(ESCAPE)
        assert.equal(isInert(button), false)
    })

    it('does nothing while it is closed', () => {
        const { sidebar } = page()

        refreshOverlay()

        assert.equal(isInert(sidebar), false)
    })
})
