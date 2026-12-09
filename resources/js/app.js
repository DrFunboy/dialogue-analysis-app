import 'bootstrap/dist/css/bootstrap.min.css';
import '../css/app.css';
import { createApp } from 'vue';
import App from './App.vue';

const page = JSON.parse(document.getElementById('page-data').textContent);
createApp(App, { page }).mount('#app');
