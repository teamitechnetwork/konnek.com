'use server';
import { cookies } from 'next/headers';
import { redirect } from 'next/navigation';
import { api } from './api';

export async function login(form) {
  const res = await api('login', { login: form.get('login'), password: form.get('password') });
  if (!res.token) redirect('/?error=' + encodeURIComponent(res.error));
  (await cookies()).set('session', res.token, { httpOnly: true, secure: process.env.NODE_ENV === 'production', sameSite: 'lax', maxAge: 604800 });
  redirect('/');
}
export async function publish(form) {
  const res = await api('post', { content: form.get('content') });
  redirect(res.ok ? '/' : '/?error=' + encodeURIComponent(res.error));
}
export async function logout() {
  (await cookies()).delete('session');
  redirect('/');
}
