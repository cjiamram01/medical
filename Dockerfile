FROM php:8.3-cli

# Install PDO MySQL extension
RUN docker-php-ext-install pdo pdo_mysql mysqli

# Set working directory
WORKDIR /app/medical-api

# Copy all project files
COPY . /app

# Expose port
EXPOSE 8050

# Start PHP built-in server
CMD ["php", "-S", "0.0.0.0:8050", "router.php"]