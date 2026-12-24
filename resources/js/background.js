// Filament's modal keeps Tab inside itself but leaves the page behind it open to the mouse and to a
// screen reader's browse mode. Everything outside the modal is made inert while it is open.
const NOTIFICATIONS = '.fi-no'

let blocked = new Set()

function holdsNotifications(node) {
    return (
        node.closest(NOTIFICATIONS) !== null ||
        node.querySelector(NOTIFICATIONS) !== null
    )
}

function outsideOf(element) {
    const outside = []

    for (
        let node = element;
        node.parentElement && node !== document.body;
        node = node.parentElement
    ) {
        outside.push(
            ...[...node.parentElement.children].filter(
                (sibling) => sibling !== node,
            ),
        )
    }

    return outside
}

// Safe to repeat while blocked: a Livewire refresh strips the attribute from what it re-renders.
export function blockBackground(element) {
    outsideOf(element)
        .filter(
            (node) => !node.hasAttribute('inert') && !holdsNotifications(node),
        )
        .forEach((node) => {
            node.setAttribute('inert', '')
            blocked.add(node)
        })
}

export function releaseBackground() {
    blocked.forEach((node) => node.removeAttribute('inert'))
    blocked = new Set()
}
