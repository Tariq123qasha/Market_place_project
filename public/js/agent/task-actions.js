// إجراءات المهام (accept/reject/status)
window.TaskActions = {
    async update(taskId, newStatus, options = {}) {
        if (options.confirm && !confirm(options.confirm)) return;
        if (options.prompt) {
            const value = prompt(options.prompt);
            if (!value) return;
            options.data = { ...options.data, reason: value };
        }

        Alpine.store('app').start();

        try {
            const r = await fetch(`/agent/tasks/${taskId}/status`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ status: newStatus, ...options.data }),
            });
            const data = await r.json();
            if (r.ok) {
                toastr.success('تم التحديث');
                if (options.reload !== false) location.reload();
            } else {
                toastr.error(data.message || 'خطأ');
            }
        } catch (e) {
            toastr.error('خطأ في الاتصال');
        } finally {
            Alpine.store('app').stop();
        }
    },
};