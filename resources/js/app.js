import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import Swiper from 'swiper';
import { Navigation, Pagination, Autoplay } from 'swiper/modules';
import AOS from 'aos';
import 'aos/dist/aos.css';
import 'swiper/css';
import 'swiper/css/navigation';
import 'swiper/css/pagination';

// تسجيل موديولات Swiper
Swiper.use([Navigation, Pagination, Autoplay]);

// جعل المكتبات متاحة عالمياً
window.Alpine = Alpine;
window.Chart = Chart;
window.Swiper = Swiper;
window.AOS = AOS;

// بدء Alpine
Alpine.start();

console.log('🚀 جميع المكتبات تم تحميلها!');