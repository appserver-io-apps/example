# Example application

 [![Tests](https://github.com/appserver-io-apps/example/actions/workflows/tests.yml/badge.svg)](https://github.com/appserver-io-apps/example/actions/workflows/tests.yml)

The example application of [appserver.io](https://github.com/appserver-io/appserver). It shows servlets, sessions and security, stateless,
stateful and singleton beans, Doctrine, the message queue, timers and aspects.

![The home page: 64 lines form the logo of appserver.io, the yellow ones belong to threads that are working](docs/threads.png)

The button on the home page starts 64 PHP threads within one request. Each line belongs to one of them and glows for as long as it has worked:
together they wait about 45 seconds, you wait 1.2. The code is in
[ThreadsServlet.php](src/WEB-INF/classes/AppserverIo/Apps/Example/Servlets/ThreadsServlet.php). Every other page shows which classes have been
involved in handling the request.

## Run it

The Docker image of the server contains it:

```sh
docker build -t appserver https://github.com/appserver-io/appserver.git#2.0.1
docker run --rm -it --init -p 127.0.0.1:9080:9080 appserver
```

Open <http://127.0.0.1:9080/example/> and log in as `appserver` with the password `appserver.i0`.

To work on it, clone this repository and use your copy instead of the one in the image:

```sh
composer install --ignore-platform-req=php --ignore-platform-req=ext-fhreads
docker run --rm -it --init -p 127.0.0.1:9080:9080 -v "$PWD/src:/opt/appserver/webapps/example" appserver
```

The server reads the classes when it starts, so restart it after a change.

## Where to look

| | |
|---|---|
| `src/WEB-INF/classes` | actions, servlets and aspects |
| `src/META-INF/classes` | beans, entities, message receivers and timers |
| `src/META-INF/*.xml`, `src/WEB-INF/web.xml` | configuration, data source, message queues, users |
| `src/dhtml`, `src/WEB-INF/layout` | templates, and what they have in common |
| `src/static` | stylesheet, script, font ([Overpass](https://github.com/RedHatOfficial/Overpass), SIL Open Font License) |

`Dockerfile`, `docker-compose.yml` and the directory `docker` belong to version 2 of the application, that runs with appserver.io 1.1. They
spread the application over several containers and have not been ported.
