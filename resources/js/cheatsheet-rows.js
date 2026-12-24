const PRESENCE = 'data-fsk-presence'
const LABEL = '[data-fsk-label]'
const NO_MATCHES = 'data-fsk-no-matches'

function setHidden(element, hidden) {
    hidden
        ? element.setAttribute('hidden', '')
        : element.removeAttribute('hidden')
}

// Filament's own search boxes compare text this way, so "edit" finds "Éditions" here too. The second and
// third ranges are the Arabic hamza and vowel marks, which most people leave out when they type.
function normalize(text) {
    return text
        .normalize('NFD')
        .replace(/[\u0300-\u036f\u064b-\u065f\u0670]/g, '')
        .toLowerCase()
}

// The selector is built from a registered row-action name, so a name that is not valid CSS makes it
// throw. Such a row stays listed.
function isPresent(row) {
    if (!row.hasAttribute(PRESENCE)) {
        return true
    }

    try {
        return document.querySelector(row.getAttribute(PRESENCE)) !== null
    } catch {
        return true
    }
}

function matchesQuery(row, query) {
    return (
        query === '' ||
        normalize(row.querySelector(LABEL)?.textContent ?? '').includes(query)
    )
}

// A live region is announced when its text changes, so the message is written only when it differs.
function announce(element, isEmpty) {
    const region = element.querySelector(`[${NO_MATCHES}]`)
    const message = isEmpty ? region?.getAttribute(NO_MATCHES) : ''

    if (region && region.textContent !== message) {
        region.textContent = message
    }
}

// A row action on a relation manager or a table widget is listed by the server without knowing whether
// that table has it: those tables load after the page. Each such row names the control it needs, and is
// shown only while the page has one. Checked on every call, since a lazy table can arrive at any time.
export function syncRows(element, filterText = '') {
    const query = normalize(filterText.trim())
    let hasMatch = false

    element.querySelectorAll('.fsk-group').forEach((group) => {
        const rows = [...group.querySelectorAll('.fsk-row')]
        const shown = rows.filter(
            (row) => isPresent(row) && matchesQuery(row, query),
        )

        rows.forEach((row) => setHidden(row, !shown.includes(row)))
        setHidden(group, rows.length > 0 && shown.length === 0)
        hasMatch ||= shown.length > 0
    })

    announce(element, query !== '' && !hasMatch)
}
