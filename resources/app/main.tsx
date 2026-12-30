import './styles/app.css';
import { httpApi } from './api/http';
import { start } from './start';

start(httpApi);

if ('serviceWorker' in navigator && location.protocol === 'https:') {
    addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => undefined));
}
