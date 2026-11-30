import type { ReactElement } from 'react';
import * as React from 'react';
import ReactECharts, { type EChartsReactProps } from 'echarts-for-react';
import type { EChartsOption } from 'echarts';

const LESS_MOTION = '(prefers-reduced-motion: reduce)';

function onMotionSetting(change: () => void): () => void {
    const media = window.matchMedia(LESS_MOTION);
    media.addEventListener('change', change);
    return () => {
        media.removeEventListener('change', change);
    };
}

/**
 * An ECharts chart that draws at once for someone whose system asks for less
 * motion: bars and slices grew for a second for everyone, whatever they chose.
 */
export function Chart({ option, ...props }: EChartsReactProps): ReactElement {
    const still = React.useSyncExternalStore(
        onMotionSetting,
        () => window.matchMedia(LESS_MOTION).matches,
        () => false,
    );
    // echarts-for-react types the option as any; every chart here passes an EChartsOption.
    const chartOption = option as EChartsOption;
    const shown = React.useMemo(
        (): EChartsOption => (still ? { ...chartOption, animation: false } : chartOption),
        [chartOption, still],
    );

    return <ReactECharts option={shown} {...props} />;
}
