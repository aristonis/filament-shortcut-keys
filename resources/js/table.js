import { noteClick } from './inflight.js'
import { safeQuery } from './query.js'

// The table handler owns a "focused row" cursor because table shortcuts (select, edit, delete, custom
// row actions) all act on one row, and Filament renders no such cursor of its own. j and k start and
// move it, the arrows move it once it is live, Escape releases it; row-scoped actions read it. State
// is per-page, so index.js resets it on navigation.

// Record rows only: Filament also renders a column-search row and group headers as tr.fi-ta-row. A
// record row's wire:key ends in its record key, which is how the cursor remembers it.
const ROW_SELECTOR = 'tr.fi-ta-row[wire\\:key*=".table.records."]'
// Only a table's own search field: the panel's global search in the topbar is also a search input,
// and it comes first in the page.
const SEARCH_SELECTOR = '.fi-ta-search-field input'
// The root of one table, wrapping its search field and its pagination. A record page with a relation
// manager, or a dashboard with table widgets, has several.
const TABLE_SELECTOR = '.fi-ta'
// The checkbox in the header, or the one above a stacked table on a narrow screen; one of them is hidden.
const PAGE_CHECKBOX_SELECTOR = '.fi-ta-page-checkbox'
const FILTERS_DROPDOWN_SELECTOR =
    '.fi-ta-filters-dropdown .fi-dropdown-trigger button'
// The filters in a modal, or in a panel that folds away.
const FILTERS_TOGGLE_SELECTOR =
    '.fi-modal-trigger:has(+ .fi-ta-filters-modal) button, .fi-ta-filters-trigger-action-ctn button'
const FILTER_FIELD_SELECTOR =
    '.fi-ta-filters .fi-sc :is(input, select, textarea, button)'
const FOCUS_CLASS = 'fi-hotkey-row-focused'

function rows() {
    return [...document.querySelectorAll(ROW_SELECTOR)]
}

function keyOf(row) {
    return row.getAttribute('wire:key')
}

// Match on rel, which Filament emits on both the simple and the numbered pagination. The visible
// label and the aria-label are translated, so matching on those breaks in any non-English panel.
function paginationLink(scope, direction) {
    return scope.querySelector(`.fi-pagination [rel="${direction}"]`)
}

export function createTableHandler() {
    // The cursor remembers a record by its key. A sort, a search or a poll re-renders the rows, so a
    // remembered position would point a row action at a different record.
    let focusedKey = null

    function paint(all) {
        all.forEach((row) => {
            const focused = focusedKey !== null && keyOf(row) === focusedKey
            row.classList.toggle(FOCUS_CLASS, focused)
            // Inline outline so the cursor is visible without shipping a stylesheet.
            row.style.outline = focused ? '2px solid currentColor' : ''
            row.style.outlineOffset = focused ? '-2px' : ''
        })
    }

    // The marked record's current row, repainted because a re-render strips the mark. A record that
    // left the table takes the cursor with it.
    function focusedRow() {
        if (focusedKey === null) {
            return null
        }

        const all = rows()
        const row = all.find((candidate) => keyOf(candidate) === focusedKey)

        if (!row) {
            focusedKey = null
        }

        paint(all)
        return row ?? null
    }

    function moveFocus(step) {
        const all = rows()
        if (all.length === 0) {
            return false
        }

        // From "no row", down starts at the top and up starts at the bottom.
        const current = all.indexOf(focusedRow())
        const start =
            current < 0 ? (step > 0 ? 0 : all.length - 1) : current + step
        const row = all[Math.max(0, Math.min(all.length - 1, start))]
        focusedKey = keyOf(row)
        paint(all)

        // The cursor takes real focus, or Enter and Space would press whatever was clicked last
        // instead of acting on the marked row. -1 keeps rows out of the Tab order.
        if (!row.hasAttribute('tabindex')) {
            row.setAttribute('tabindex', '-1')
        }
        row.focus({ preventScroll: true })
        row.scrollIntoView({ block: 'nearest' })
        return true
    }

    // The arrows belong to the page (scrolling it, or a wide table sideways) until j or k starts the
    // cursor, and go back to it once the user focuses something else. Focus that fell back to the
    // page, as when a re-render replaced the focused row, keeps them; a click on the page releases
    // the cursor through onPointerDown instead.
    function isCursorLive() {
        const row = focusedRow()
        if (!row) {
            return false
        }

        const active = document.activeElement
        if (!active || active.tagName === 'BODY') {
            return true
        }

        return active === row || Boolean(active.closest?.(ROW_SELECTOR))
    }

    function drop() {
        focusedKey = null
        paint(rows())
    }

    // Escape counts only while the cursor is live. A stale cursor goes away and Escape goes to the
    // page.
    function release() {
        const row = focusedRow()
        if (!row) {
            return false
        }

        const live = isCursorLive()
        drop()

        if (live) {
            row.blur?.()
        }
        return live
    }

    // The table the cursor is in, for the keys that act on a whole table. With no cursor, the whole page,
    // whose first table is the one in view.
    function scope() {
        return focusedRow()?.closest?.(TABLE_SELECTOR) ?? document
    }

    function clickInRow(selector) {
        const row = focusedRow()
        const target = row && safeQuery(row, selector)
        if (!target) {
            return false
        }

        noteClick(target)
        target.click()
        return true
    }

    function findVisible(selector, root = scope()) {
        return [...root.querySelectorAll(selector)].find(
            (element) => element.getClientRects().length > 0,
        )
    }

    function toggleAllRows() {
        const checkbox = findVisible(PAGE_CHECKBOX_SELECTOR)
        if (!checkbox || checkbox.disabled) {
            return false
        }

        checkbox.click()
        return true
    }

    function openFiltersOf(table) {
        const dropdown = findVisible(FILTERS_DROPDOWN_SELECTOR, table)
        if (dropdown) {
            // The panel follows its trigger in the page, so Tab carries on into the filters.
            dropdown.focus()
            // Filament opens a dropdown when the mouse button goes down.
            dropdown.dispatchEvent(
                new MouseEvent('mousedown', { bubbles: true, button: 0 }),
            )
            return true
        }

        const toggle = findVisible(FILTERS_TOGGLE_SELECTOR, table)
        if (toggle) {
            toggle.focus()
            toggle.click()
            // A panel that unfolds sits anywhere around the table, out of reach of Tab, so focus goes
            // into it once it shows. After a press that folds it there is no field to find.
            setTimeout(() => findVisible(FILTER_FIELD_SELECTOR, table)?.focus())
            return true
        }

        const field = findVisible(FILTER_FIELD_SELECTOR, table)
        field?.focus()
        return field !== undefined
    }

    // Table by table, since each can show its filters in a different way.
    function openFilters() {
        const current = focusedRow()?.closest?.(TABLE_SELECTOR)
        const tables = current
            ? [current]
            : [...document.querySelectorAll(TABLE_SELECTOR)]

        return tables.some(openFiltersOf)
    }

    function runBehavior(behavior) {
        switch (behavior) {
            case 'search': {
                const input = scope().querySelector(SEARCH_SELECTOR)
                if (!input) return false
                input.focus()
                return true
            }
            case 'row-up':
                return isCursorLive() && moveFocus(-1)
            case 'row-down':
                return isCursorLive() && moveFocus(1)
            case 'cursor-up':
                return moveFocus(-1)
            case 'cursor-down':
                return moveFocus(1)
            case 'cursor-release':
                return release()
            case 'select-all':
                return toggleAllRows()
            case 'filters':
                return openFilters()
            case 'select':
                return clickInRow('input[type="checkbox"]')
            // An Edit action is an anchor on a resource that registers an edit page and a button when it
            // opens a modal. Filament gives both a wire:key, with the record hash appended.
            case 'edit':
                return clickInRow('[wire\\:key*=".actions.edit."]')
            case 'delete':
                return clickInRow('[wire\\:key*=".actions.delete."]')
            case 'page-prev':
            case 'page-next': {
                if (!isCursorLive()) return false
                // Which arrow key carries which direction is decided server-side (mirrored in an
                // RTL panel); by the time it reaches here the behavior is already the real one.
                const link = paginationLink(
                    scope(),
                    behavior === 'page-prev' ? 'prev' : 'next',
                )
                if (!link) return false
                link.click()
                return true
            }
            default:
                return false
        }
    }

    function handle(binding) {
        const activation = binding.activation

        if (!activation) {
            return false
        }

        // A custom row action arrives as a click. Its selector matches a button in every row, so the
        // focused row picks the one to press.
        if (activation.kind === 'click') {
            return clickInRow(activation.selector)
        }

        if (activation.kind === 'table') {
            return runBehavior(activation.behavior)
        }

        return false
    }

    handle.reset = () => {
        focusedKey = null
    }

    handle.onPointerDown = (event) => {
        if (focusedKey !== null && !event.target?.closest?.(ROW_SELECTOR)) {
            drop()
        }
    }

    return handle
}
