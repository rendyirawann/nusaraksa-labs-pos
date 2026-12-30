import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../network/envelope.dart';

class PagedState<T> {
  const PagedState({
    this.items = const [],
    this.page = 0,
    this.hasMore = true,
    this.loading = false,
    this.loadingMore = false,
    this.error,
  });

  final List<T> items;
  final int page;
  final bool hasMore;
  final bool loading;
  final bool loadingMore;
  final Object? error;

  bool get initialLoading => loading && items.isEmpty;

  PagedState<T> copyWith({
    List<T>? items,
    int? page,
    bool? hasMore,
    bool? loading,
    bool? loadingMore,
    Object? error,
    bool clearError = false,
  }) =>
      PagedState(
        items: items ?? this.items,
        page: page ?? this.page,
        hasMore: hasMore ?? this.hasMore,
        loading: loading ?? this.loading,
        loadingMore: loadingMore ?? this.loadingMore,
        error: clearError ? null : (error ?? this.error),
      );
}

/// Pengendali daftar berhalaman umum: muat ulang & muat berikutnya.
class PagedController<T> extends StateNotifier<PagedState<T>> {
  PagedController(this._fetch) : super(PagedState<T>(loading: true)) {
    refresh();
  }

  final Future<Paged<T>> Function(int page) _fetch;
  int _seq = 0;

  Future<void> refresh() async {
    if (!mounted) return;
    final seq = ++_seq;
    state = state.copyWith(loading: true, clearError: true);
    try {
      final res = await _fetch(1);
      if (!mounted || seq != _seq) return;
      state = PagedState(items: res.items, page: 1, hasMore: res.hasMore);
    } catch (e) {
      if (!mounted || seq != _seq) return;
      state = state.copyWith(loading: false, error: e);
    }
  }

  Future<void> loadMore() async {
    if (!mounted) return;
    if (state.loading || state.loadingMore || !state.hasMore) return;
    final seq = _seq;
    state = state.copyWith(loadingMore: true);
    try {
      final res = await _fetch(state.page + 1);
      if (!mounted || seq != _seq) return;
      state = state.copyWith(
        items: [...state.items, ...res.items],
        page: state.page + 1,
        hasMore: res.hasMore,
        loadingMore: false,
      );
    } catch (e) {
      if (!mounted || seq != _seq) return;
      state = state.copyWith(loadingMore: false, error: e);
    }
  }
}
