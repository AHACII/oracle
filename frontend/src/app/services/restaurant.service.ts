import { Injectable } from '@angular/core';
import { HttpClient, HttpHeaders } from '@angular/common/http';
import { BehaviorSubject, Observable, OperatorFunction, catchError, map, tap, throwError } from 'rxjs';
import { Dish, CartItem, Order, Reservation, Category } from '../models/dish.model';
import { environment } from '../../environments/environment';

@Injectable({ providedIn: 'root' })
export class RestaurantService {
  private readonly api = environment.apiUrl;
  private dishesSubject = new BehaviorSubject<Dish[]>([]);
  private cartSubject = new BehaviorSubject<CartItem[]>([]);
  private ordersSubject = new BehaviorSubject<Order[]>([]);
  private reservationsSubject = new BehaviorSubject<Reservation[]>([]);
  private categoriesSubject = new BehaviorSubject<Category[]>([]);
  private errorSubject = new BehaviorSubject<string | null>(null);
  private loadingSubject = new BehaviorSubject<boolean>(false);

  dishes$ = this.dishesSubject.asObservable();
  cart$ = this.cartSubject.asObservable();
  orders$ = this.ordersSubject.asObservable();
  reservations$ = this.reservationsSubject.asObservable();
  categories$ = this.categoriesSubject.asObservable();
  error$ = this.errorSubject.asObservable();
  loading$ = this.loadingSubject.asObservable();

  constructor(private http: HttpClient) {
    this.refreshMenu();
    this.refreshOrders();
  }

  setAdminKey(key: string): Observable<boolean> {
    return this.http.get(`${this.api}/admin/dashboard`, { headers: new HttpHeaders({ 'X-Admin-Key': key }) })
      .pipe(this.report(), map(() => {
        sessionStorage.setItem('gourmet_admin_key', key);
        this.refreshAdminData();
        return true;
      }));
  }

  clearAdminKey(): void { sessionStorage.removeItem('gourmet_admin_key'); }
  hasAdminKey(): boolean { return !!sessionStorage.getItem('gourmet_admin_key'); }

  private adminHeaders(): { headers: HttpHeaders } {
    return { headers: new HttpHeaders({ 'X-Admin-Key': sessionStorage.getItem('gourmet_admin_key') ?? '' }) };
  }

  private report<T>(): OperatorFunction<T, T> {
    return catchError((error: any) => {
      const message = error?.error?.message ?? 'Erreur de communication avec le serveur.';
      this.errorSubject.next(message);
      return throwError(() => error);
    }) as OperatorFunction<T, T>;
  }

  clearError(): void { this.errorSubject.next(null); }

  refreshMenu(): void {
    this.loadingSubject.next(true);
    this.http.get<Category[]>(`${this.api}/categories`).pipe(this.report<Category[]>()).subscribe({next: data => this.categoriesSubject.next(data), error: () => {}});
    this.http.get<Dish[]>(`${this.api}/dishes`).pipe(this.report<Dish[]>()).subscribe({
      next: data => this.dishesSubject.next(data),
      complete: () => this.loadingSubject.next(false),
      error: () => this.loadingSubject.next(false)
    });
  }

  refreshOrders(): void {
    if (!this.hasAdminKey()) return;
    this.http.get<Order[]>(`${this.api}/admin/orders`, this.adminHeaders()).pipe(this.report<Order[]>()).subscribe({next: data => this.ordersSubject.next(data), error: () => {}});
  }

  refreshAdminData(): void {
    this.refreshMenu();
    this.refreshOrders();
    this.http.get<Reservation[]>(`${this.api}/admin/reservations`, this.adminHeaders())
      .pipe(this.report<Reservation[]>()).subscribe({next: data => this.reservationsSubject.next(data), error: () => {}});
  }

  getDishes(): Dish[] { return this.dishesSubject.value; }
  getDishesByCategory(category: string): Dish[] {
    return !category || category === 'all' ? this.dishesSubject.value : this.dishesSubject.value.filter(d => d.category === category);
  }
  searchDishes(query: string): Dish[] {
    const q = query.toLowerCase();
    return this.dishesSubject.value.filter(d => d.name.toLowerCase().includes(q) || d.description.toLowerCase().includes(q));
  }

  addDish(dish: Omit<Dish, 'id'>): void {
    const category = this.categoriesSubject.value.find(c => c.name === dish.category);
    if (!category) { this.errorSubject.next('Categorie inconnue.'); return; }
    this.http.post(`${this.api}/admin/dishes`, { ...dish, category_id: category.id }, this.adminHeaders())
      .pipe(this.report()).subscribe({next: () => this.refreshMenu(), error: () => {}});
  }
  updateDish(dish: Dish): void {
    const category = this.categoriesSubject.value.find(c => c.name === dish.category);
    if (!category) { this.errorSubject.next('Categorie inconnue.'); return; }
    this.http.put(`${this.api}/admin/dishes/${dish.id}`, { ...dish, category_id: category.id }, this.adminHeaders())
      .pipe(this.report()).subscribe({next: () => this.refreshMenu(), error: () => {}});
  }
  deleteDish(id: number): void {
    this.http.delete(`${this.api}/admin/dishes/${id}`, this.adminHeaders()).pipe(this.report()).subscribe({next: () => this.refreshMenu(), error: () => {}});
  }

  getCategories(): Category[] { return this.categoriesSubject.value; }
  addCategory(category: Omit<Category, 'id'>): void {
    this.http.post(`${this.api}/admin/categories`, category, this.adminHeaders()).pipe(this.report()).subscribe({next: () => this.refreshMenu(), error: () => {}});
  }
  updateCategory(category: Category): void {
    this.http.put(`${this.api}/admin/categories/${category.id}`, category, this.adminHeaders()).pipe(this.report()).subscribe({next: () => this.refreshMenu(), error: () => {}});
  }
  deleteCategory(id: number): void {
    this.http.delete(`${this.api}/admin/categories/${id}`, this.adminHeaders()).pipe(this.report()).subscribe({next: () => this.refreshMenu(), error: () => {}});
  }

  getCart(): CartItem[] { return this.cartSubject.value; }
  addToCart(dish: Dish): void {
    const cart = [...this.cartSubject.value];
    const existing = cart.find(item => item.dish.id === dish.id);
    if (existing) existing.quantity += 1;
    else cart.push({ dish, quantity: 1 });
    this.cartSubject.next(cart);
  }
  updateCartItemQuantity(id: number, quantity: number): void {
    if (quantity <= 0) { this.removeFromCart(id); return; }
    this.cartSubject.next(this.cartSubject.value.map(item => item.dish.id === id ? { ...item, quantity } : item));
  }
  removeFromCart(id: number): void { this.cartSubject.next(this.cartSubject.value.filter(item => item.dish.id !== id)); }
  clearCart(): void { this.cartSubject.next([]); }
  getCartTotal(): number { return this.cartSubject.value.reduce((sum, item) => sum + item.dish.price * item.quantity, 0); }
  getCartItemCount(): number { return this.cartSubject.value.reduce((sum, item) => sum + item.quantity, 0); }

  getOrders(): Order[] { return this.ordersSubject.value; }
  addOrder(data: Omit<Order, 'id' | 'date' | 'status'>): Observable<Order> {
    const payload = { customerName: data.customerName, phone: data.phone, orderType: data.orderType,
      items: data.items.map(item => ({ dish_id: item.dish.id, quantity: item.quantity })) };
    return this.http.post<Order>(`${this.api}/orders`, payload).pipe(this.report<Order>(), tap(() => { this.clearCart(); this.refreshOrders(); }));
  }
  updateOrderStatus(id: number, status: Order['status']): void {
    this.http.put(`${this.api}/admin/orders/${id}/status`, { status }, this.adminHeaders()).pipe(this.report()).subscribe({next: () => this.refreshOrders(), error: () => {}});
  }
  deleteOrder(id: number): void {
    this.http.delete(`${this.api}/admin/orders/${id}`, this.adminHeaders()).pipe(this.report()).subscribe({next: () => this.refreshOrders(), error: () => {}});
  }

  getReservations(): Reservation[] { return this.reservationsSubject.value; }
  addReservation(data: Omit<Reservation, 'id' | 'status'>): Observable<Reservation> {
    return this.http.post<Reservation>(`${this.api}/reservations`, {
      name: data.name, email: data.email, phone: data.phone,
      numberOfPeople: data.numberOfPeople, date: new Date(data.date).toISOString().slice(0, 10), time: data.time
    }).pipe(this.report<Reservation>(), tap(() => {
      if (this.hasAdminKey()) this.refreshAdminData();
    }));
  }
  updateReservationStatus(id: number, status: Reservation['status']): void {
    this.http.put(`${this.api}/admin/reservations/${id}/status`, { status }, this.adminHeaders()).pipe(this.report()).subscribe({next: () => this.refreshAdminData(), error: () => {}});
  }
  deleteReservation(id: number): void {
    this.http.delete(`${this.api}/admin/reservations/${id}`, this.adminHeaders()).pipe(this.report()).subscribe({next: () => this.refreshAdminData(), error: () => {}});
  }
}
