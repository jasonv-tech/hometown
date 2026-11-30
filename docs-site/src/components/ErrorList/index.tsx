import React from 'react';
import Link from '@docusaurus/Link';
import useDocusaurusContext from '@docusaurus/useDocusaurusContext';
import errors from '@site/static/errors.json';

interface ApiError {
  code: string;
  slug: string;
  status: number;
  help: Record<string, { title: string }>;
}

/** Every error code the API returns, by HTTP status, linking to its page. */
export default function ErrorList(): React.ReactElement {
  const { i18n } = useDocusaurusContext();
  const language = i18n.currentLocale === 'es' ? 'es' : 'en';

  return (
    <table>
      <thead>
        <tr>
          <th>HTTP</th>
          <th>{language === 'es' ? 'Código' : 'Code'}</th>
          <th>{language === 'es' ? 'Título' : 'Title'}</th>
        </tr>
      </thead>
      <tbody>
        {(errors as ApiError[]).map((e) => (
          <tr key={e.code}>
            <td>{e.status}</td>
            <td>
              <Link to={`/docs/errors/${e.slug}`}>
                <code>{e.code}</code>
              </Link>
            </td>
            <td>{e.help[language].title}</td>
          </tr>
        ))}
      </tbody>
    </table>
  );
}
