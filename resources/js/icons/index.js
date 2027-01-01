import Vue from 'vue';
import SvgIcon from '@/components/SvgIcon';

// register globally
Vue.component('svg-icon', SvgIcon);

// Sprite SVG manual (pengganti svg-sprite-loader symbolId 'icon-[name]'):
// semua file di ./svg menjadi <symbol id="icon-<nama>"> dalam satu <svg>
// tersembunyi, dirujuk SvgIcon lewat <use href="#icon-<nama>">.
const svgFiles = import.meta.glob('./svg/*.svg', {
  eager: true,
  query: '?raw',
  import: 'default',
});

export const iconNames = Object.keys(svgFiles).map(filePath =>
  filePath.replace(/^\.\/svg\/(.*)\.svg$/, '$1')
);

function buildSprite() {
  const symbols = Object.keys(svgFiles).map(filePath => {
    const name = filePath.replace(/^\.\/svg\/(.*)\.svg$/, '$1');
    const raw = svgFiles[filePath];
    const viewBoxMatch = raw.match(/viewBox="([^"]+)"/);
    let viewBox = viewBoxMatch ? viewBoxMatch[1] : null;
    if (!viewBox) {
      const w = raw.match(/<svg[^>]*\swidth="(\d+(?:\.\d+)?)"/);
      const h = raw.match(/<svg[^>]*\sheight="(\d+(?:\.\d+)?)"/);
      viewBox = w && h ? `0 0 ${w[1]} ${h[1]}` : '0 0 24 24';
    }
    const inner = raw
      .replace(/^[\s\S]*?<svg[^>]*>/, '')
      .replace(/<\/svg>\s*$/, '');
    return `<symbol id="icon-${name}" viewBox="${viewBox}">${inner}</symbol>`;
  });
  const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
  svg.setAttribute('aria-hidden', 'true');
  svg.style.cssText = 'position:absolute;width:0;height:0;overflow:hidden';
  svg.innerHTML = symbols.join('');
  document.body.insertBefore(svg, document.body.firstChild);
}

if (document.body) {
  buildSprite();
} else {
  document.addEventListener('DOMContentLoaded', buildSprite);
}
