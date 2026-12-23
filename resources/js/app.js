import './bootstrap';
import Alpine from 'alpinejs';
import { rupiahInput } from './rupiah-input';

window.Alpine = Alpine;
Alpine.data('rupiahInput', rupiahInput);
Alpine.start();
