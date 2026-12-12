# Graph
A simple visualizer for list of outgoing links. Just loads config file and displays it as pretty and simple as it can be. You also can select here a themes, but there's not so much of em. Initially graph was able to generate real graph of linked items from config, but I decide that this approach is just hard to use daily, so it was simplified. Well, that's the reason of a name of this project.

## Images
| ![Base theme](<img/Graph - Base.png>) | ![Tree theme](<img/Graph - Tree.png>) |
|-|-|

You also can define custom themes by yourself by simply creating it in `styles` folder. There's is not that much elements you need to define and you always can generate it. 

## Configuration
Graph gives configuration for from `config.yaml` file. You can start with an example given in `config.yaml.example` file. To run an application you also need to install [PHP](https://www.php.net) and [PHP YAML](https://www.php.net/manual/extensions/book.yaml.php) module. Then you can simply boot an PHP server. There is an a list of command you need to execute to run application after installation of dependencies: 

```zsh
php -S localhost:8080
```

In `config.yaml` we just define 3 lists of information: main left group with list of project and two right groups with alive links and others. On mobile phones this three groups are organized in bit another order: alive links goes first, then project and then other.
