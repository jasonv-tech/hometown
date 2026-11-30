import React from 'react';
import Layout from '@theme/Layout';
import Link from '@docusaurus/Link';
import Translate, { translate } from '@docusaurus/Translate';

const cards = [
  { to: '/docs/quickstart', title: translate({ message: 'Make your first estimate' }), text: translate({ message: 'A test key and one curl command, in five minutes.' }) },
  { to: '/docs/reference/hometown-workforce-estimate-api', title: translate({ message: 'API reference' }), text: translate({ message: 'Every operation, field and error of version 2026-10-05.' }) },
  { to: '/docs/errors', title: translate({ message: 'Errors' }), text: translate({ message: 'What each error code means and how to fix it.' }) },
];

export default function Home(): React.ReactElement {
  return (
    <Layout title={translate({ message: 'Estimate API' })} description={translate({ message: 'Hours, rate and a price range for home-service jobs, from a description or a photo.' })}>
      <main className="container">
        <section className="home-hero">
          <h1>
            <Translate>Price home-service jobs from what customers write</Translate>
          </h1>
          <p>
            <Translate>Send a description, a conversation or photos. Get the job, the labor hours, the rate and a price range in the currency of the region.</Translate>
          </p>
        </section>
        <section className="home-cards">
          {cards.map((card) => (
            <Link key={card.to} to={card.to} className="home-card">
              <h2 className="home-card__title">{card.title}</h2>
              <p>{card.text}</p>
            </Link>
          ))}
        </section>
      </main>
    </Layout>
  );
}
