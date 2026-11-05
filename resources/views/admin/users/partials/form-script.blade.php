@push('scripts')
<script>
function userForm(mode) {
    return {
        form: {
            user_type: '{{ old('user_type', $user?->user_type ?? 'support') }}',
        },
        init() {
            // مزامنة عند تغيير نوع الحساب (فقط في create)
            this.$watch('form.user_type', (val) => {
                // يمكن إضافة منطق إضافي هنا
            });
        }
    }
}
</script>
@endpush