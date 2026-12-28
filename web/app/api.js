import { cookies } from 'next/headers';

export async function api(route, body) {
  const session = (await cookies()).get('session')?.value || '';
  try {
    const res = await fetch(`${process.env.API_URL}?r=${route}`, {
      method: body ? 'POST' : 'GET',
      headers: { 'Content-Type': 'application/json', 'X-Api-Key': process.env.API_KEY, 'X-Session': session },
      body: body && JSON.stringify(body),
      cache: 'no-store',
    });
    return await res.json();
  } catch {
    return { error: 'Konnek could not reach the server. Try again shortly.' };
  }
}
