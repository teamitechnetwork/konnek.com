import { cookies } from 'next/headers';
import { api } from './api';
import { login, logout, publish } from './actions';

export default async function Home({ searchParams }) {
  const { error } = await searchParams;
  const signedIn = (await cookies()).has('session');
  const feed = signedIn ? await api('feed') : null;

  if (!feed?.posts) return (
    <main>
      <h1>Konnek. Grow. Get hired.</h1>
      {(error || feed?.error) && <p role="alert">{error || feed.error}</p>}
      <form action={login}>
        <label>Username or email<input name="login" autoComplete="username" required /></label>
        <label>Password<input name="password" type="password" autoComplete="current-password" required /></label>
        <button>Sign in</button>
      </form>
    </main>
  );

  return (
    <main>
      <header><h2>Konnek</h2><form action={logout}><button className="quiet">Sign out</button></form></header>
      {error && <p role="alert">{error}</p>}
      <form action={publish}>
        <label>Share what you are working on<textarea name="content" rows="3" maxLength="1500" required /></label>
        <button>Publish</button>
      </form>
      {feed.posts.length === 0 && <p>No public posts yet. Publish the first one.</p>}
      {feed.posts.map(p => (
        <article key={p.id}>
          <strong>{p.name}</strong> <time>{p.created.slice(0, 10)}</time>
          <p>{p.content}</p>
        </article>
      ))}
    </main>
  );
}
