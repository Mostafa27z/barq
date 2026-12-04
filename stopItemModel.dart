import 'package:flutter/material.dart';

enum StopThemeVariant { teal, rose }

class StopItemModel {
  final String id;
  final int orderNumber;
  final String timeLabel; // مثال: "10:00 AM"
  final String title; // اسم المحطة ورقمها
  final int ridersCount; // عدد الركاب
  final String? imageUrl; // صورة مميزة للمحطة (Network أو Asset)
  final String? assetImagePath; // مسار صورة محلية (اختياري)
  final bool isNextStop; // لإظهار شارة NEXT STOP
  final bool isExpandedByDefault;
  final StopThemeVariant themeVariant;

  const StopItemModel({
    required this.id,
    required this.orderNumber,
    required this.timeLabel,
    required this.title,
    required this.ridersCount,
    this.imageUrl,
    this.assetImagePath,
    this.isNextStop = false,
    this.isExpandedByDefault = false,
    this.themeVariant = StopThemeVariant.teal,
  });

  bool get hasNoRiders => ridersCount <= 0;
  bool get hasImage =>
      (imageUrl != null && imageUrl!.isNotEmpty) ||
      (assetImagePath != null && assetImagePath!.isNotEmpty);
}
