<script>
    (() => {
        const read = (key) => JSON.parse(localStorage.getItem(key)) ?? []
        const collapsedKey = 'filament:sidebar:collapsed_groups'
        const seenKey = 'sidebar:seen_groups'
        const seen = read(seenKey)
        const unseen = @js($labels).filter((label) => !seen.includes(label))

        if (unseen.length) {
            localStorage.setItem(collapsedKey, JSON.stringify([...new Set([...read(collapsedKey), ...unseen])]))
            localStorage.setItem(seenKey, JSON.stringify([...seen, ...unseen]))
        }
    })()
</script>
