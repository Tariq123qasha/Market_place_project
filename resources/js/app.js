import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import Swiper from 'swiper';
import { Navigation, Pagination, Autoplay } from 'swiper/modules';
import AOS from 'aos';
import 'aos/dist/aos.css';
import 'swiper/css';
import 'swiper/css/navigation';
import 'swiper/css/pagination';

Swiper.use([Navigation, Pagination, Autoplay]);

window.Alpine = Alpine;
window.Chart = Chart;
window.Swiper = Swiper;
window.AOS = AOS;

// ❌ لا تستدعِ Alpine.start() — Livewire يفعلها
// ✅ إن أردت تسجيل مكونات Alpine استخدم alpine:init:
document.addEventListener('alpine:init', () => {
    // window.Alpine.data('myComponent', () => ({ ... }))
});

console.log('🚀 جميع المكتبات تم تحميلها!');