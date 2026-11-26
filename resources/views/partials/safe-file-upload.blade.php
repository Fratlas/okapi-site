<script>
window.readFileAsBase64 = function (file) {
    return new Promise(function (resolve, reject) {
        const reader = new FileReader();
        reader.onload = function () {
            resolve(String(reader.result).split(',')[1] || '');
        };
        reader.onerror = reject;
        reader.readAsDataURL(file);
    });
};

window.prepareSafeFileUpload = async function (form, config) {
    const fileInput = form.querySelector('input[type="file"][name="' + config.fileInputName + '"]');
    if (!fileInput || !fileInput.files || !fileInput.files.length) {
        return true;
    }

    const file = fileInput.files[0];
    const submitBtn = config.submitButton || form.querySelector('[type="submit"]');
    const originalHtml = submitBtn ? submitBtn.innerHTML : '';

    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Envoi du fichier...';
    }

    try {
        const response = await fetch(@json(route('fichiers.store')), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({
                filename: file.name,
                file_base64: await window.readFileAsBase64(file),
                directory: config.directory || 'factures',
            }),
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(data.error || 'Impossible d\'envoyer le fichier.');
        }

        let pathInput = form.querySelector('input[name="' + config.pathInputName + '"]');
        if (!pathInput) {
            pathInput = document.createElement('input');
            pathInput.type = 'hidden';
            pathInput.name = config.pathInputName;
            form.appendChild(pathInput);
        }
        pathInput.value = data.path;

        fileInput.removeAttribute('name');
        fileInput.disabled = true;

        return true;
    } catch (error) {
        alert(error.message || 'Impossible d\'envoyer le fichier PDF. Réessayez.');
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalHtml;
        }
        return false;
    }
};

window.bindSafeFileUpload = function (form, config) {
    if (!form) return;

    form.addEventListener('submit', async function (event) {
        const fileInput = form.querySelector('input[type="file"][name="' + config.fileInputName + '"]');
        if (!fileInput || !fileInput.files || !fileInput.files.length) {
            return;
        }

        event.preventDefault();
        const ok = await window.prepareSafeFileUpload(form, config);
        if (ok) {
            form.submit();
        }
    });
};
</script>
