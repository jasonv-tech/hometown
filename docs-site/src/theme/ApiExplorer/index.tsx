import React from 'react';
import Link from '@docusaurus/Link';
import CodeBlock from '@theme/CodeBlock';
import TabItem from '@theme/TabItem';
import Tabs from '@theme/Tabs';
import Translate from '@docusaurus/Translate';

// The reference shows the request in four languages and sends readers to "Try it" to call the API.
// The theme's own explorer builds a request form the site does not use and costs the page a second
// of script on load. Each language with an SDK shows it next to the plain HTTP request.

interface CodeSample {
  lang: string;
  label: string;
  source: string;
}

const highlight: Partial<Record<string, string>> = { curl: 'bash', nodejs: 'javascript', php: 'php', python: 'python' };

export default function ApiExplorer({ item }: { item?: { 'x-codeSamples'?: CodeSample[] } }): React.ReactElement | null {
  const samples = item?.['x-codeSamples'] ?? [];
  if (samples.length === 0) return null;

  return (
    <div className="api-samples">
      <Tabs groupId="code-sample" queryString={false}>
        {samples.map((sample) => (
          <TabItem key={`${sample.lang}-${sample.label}`} value={`${sample.lang}-${sample.label}`} label={sample.label}>
            <CodeBlock language={highlight[sample.lang] ?? 'bash'}>{sample.source}</CodeBlock>
          </TabItem>
        ))}
      </Tabs>
      <p>
        <Link to="pathname:///reference-try/">
          <Translate>Try this request with your test key</Translate>
        </Link>
      </p>
    </div>
  );
}
