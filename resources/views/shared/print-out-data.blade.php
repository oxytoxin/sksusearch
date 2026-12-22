<script>
    function printOutData(data, title) {
        const popup = window.open('', '_blank', 'height=1000,width=1000');
        if (!popup) return false;

        popup.document.write(`<html><head><link rel="stylesheet" href="{{ Vite::asset('resources/css/app.css') }}" /><\/head><body>`);
        popup.document.title = title;
        popup.document.write(data);
        popup.document.write('<\/body><\/html>');
        popup.addEventListener('load', () => popup.print(), { once: true });
        popup.document.close();
        popup.focus();
        return false;
    }
</script>
