import {mount} from 'svelte';
import '@picocss/pico/css/pico.min.css';
import '../src/designs/standard/design.css';
import '../src/styles/app.css';
import './designer.css';
import Designer from './Designer.svelte';

const target = document.getElementById('app');
if (!target) throw new Error('Missing #app');
mount(Designer, {target});
