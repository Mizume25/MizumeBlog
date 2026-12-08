import type { FC, SVGAttributes } from 'react';

// Acepta props SVG para no romper a quien le pasa className, pero pinta un PNG fijo
const AppLogoIcon: FC<SVGAttributes<SVGElement>> = () => (
    <img src="/IMG/IconApp.png" alt="Tortuguita" className='w-25 h-25 object-contain' />
);

export default AppLogoIcon;
