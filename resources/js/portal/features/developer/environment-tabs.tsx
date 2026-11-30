import React from 'react';
import type { Translate } from '@/portal/copy/use-copy';
import { Segmented } from './segmented';
import type { Environment } from './types';

/** Live or test: every list in the portal shows one environment at a time. */
export function EnvironmentTabs({
    value,
    onChange,
    t,
}: {
    value: Environment;
    onChange: (env: Environment) => void;
    t: Translate;
}): React.ReactElement {
    return (
        <Segmented
            label={t('env.label')}
            value={value}
            onChange={onChange}
            options={[
                { value: 'live', label: t('env.live') },
                { value: 'test', label: t('env.test') },
            ]}
        />
    );
}
